<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Catálogo online da loja: página pública com os produtos em estoque e pedido pelo WhatsApp. */
class CatalogService
{
    /** Cores prontas para a loja escolher. */
    public const COLORS = [
        '#111827' => 'Preto',
        '#155eef' => 'Azul',
        '#be185d' => 'Rosa',
        '#9f1239' => 'Vinho',
        '#6d28d9' => 'Roxo',
        '#047857' => 'Verde',
        '#c2410c' => 'Terracota',
        '#92400e' => 'Caramelo',
    ];

    public const PAYMENTS = [
        'pix' => 'Pix',
        'dinheiro' => 'Dinheiro',
        'cartao' => 'Cartão',
        'crediario' => 'Crediário da loja',
    ];

    public function settings(): array
    {
        $color = Setting::get('catalog_color', '#111827');
        $color = preg_match('/^#[0-9a-f]{6}$/i', (string) $color) ? strtolower($color) : '#111827';
        $payments = array_values(array_intersect(array_keys(self::PAYMENTS), explode(',', (string) Setting::get('catalog_payments', 'pix,dinheiro,cartao,crediario'))));

        return [
            'enabled' => Setting::get('catalog_enabled', '0') === '1',
            'whatsapp' => Setting::get('catalog_whatsapp') ?: tenant()->company()?->phone,
            'intro' => Setting::get('catalog_intro'),
            'show_stock' => Setting::get('catalog_show_stock', '0') === '1',
            'slug' => tenant()->company()?->catalog_slug,
            'color' => $color,
            'on_color' => self::readableOn($color),
            'logo' => Setting::get('catalog_logo') ?: null,
            'cover' => Setting::get('catalog_cover') ?: null,
            'instagram' => ltrim(trim((string) Setting::get('catalog_instagram')), '@') ?: null,
            'address' => Setting::get('catalog_address') ?: null,
            'hours' => Setting::get('catalog_hours') ?: null,
            'highlights' => collect(preg_split('/\r\n|\r|\n/', (string) Setting::get('catalog_highlights')))->map(fn ($l) => trim($l))->filter()->take(3)->values()->all(),
            'delivery' => Setting::get('catalog_delivery', '1') === '1',
            'payments' => $payments,
        ];
    }

    /** Preto ou branco: o que dá mais leitura em cima da cor da loja. */
    public static function readableOn(string $hex): string
    {
        [$r, $g, $b] = array_map(fn ($c) => hexdec($c) / 255, str_split(ltrim($hex, '#'), 2));
        $lin = fn ($c) => $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        $l = 0.2126 * $lin($r) + 0.7152 * $lin($g) + 0.0722 * $lin($b);

        return (1.05 / ($l + 0.05)) >= (($l + 0.05) / 0.05) ? '#ffffff' : '#111827';
    }

    public function suggestSlug(Company $company): string
    {
        $base = Str::slug($company->name) ?: 'loja';
        $slug = $base;
        $n = 2;
        while (Company::where('catalog_slug', $slug)->where('id', '!=', $company->id)->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }

    /** Produtos que aparecem no catálogo. */
    public function products(): Collection
    {
        return Product::sellable()
            ->where('in_catalog', true)
            ->where('sale_price', '>', 0)
            ->with('category:id,name')
            ->orderByDesc('id')
            ->get()
            // Produto com foto aparece primeiro; dentro disso, os mais novos na frente.
            ->sortBy(fn (Product $p) => empty($p->photos) ? 1 : 0)
            ->values();
    }

    /**
     * Itens da vitrine: produto comum é um item; a grade (tamanhos/cores) vira um item só,
     * com as combinações em "variants" (as esgotadas vão com estoque 0 para aparecerem riscadas).
     *
     * @param  callable(Product, int): string  $photoUrl
     * @param  Collection<int, Product>|null  $sellable  outra lista (ex.: catálogo em PDF, que não depende da loja online)
     */
    public function items(callable $photoUrl, int $newDays = 14, ?Collection $sellable = null): Collection
    {
        $catalogOnly = $sellable === null;
        $sellable ??= $this->products();
        $newSince = now()->subDays($newDays);
        $groups = $sellable->pluck('variant_group')->filter()->unique()->values();
        $members = $groups->isEmpty() ? collect() : Product::whereIn('variant_group', $groups)
            ->when($catalogOnly, fn ($q) => $q->where('in_catalog', true))
            ->where('status', '!=', \App\Enums\ProductStatus::Cancelado->value)
            ->get()
            ->groupBy('variant_group');
        $available = $sellable->keyBy('id');

        $photos = function (Collection $products) use ($photoUrl) {
            $seen = [];
            $out = [];
            foreach ($products as $p) {
                foreach (array_values($p->photos ?? []) as $i => $path) {
                    if (! isset($seen[$path]) && count($out) < 8) {
                        $seen[$path] = true;
                        $out[] = $photoUrl($p, $i);
                    }
                }
            }

            return $out;
        };

        $items = collect();
        $done = [];
        foreach ($sellable as $product) {
            if (! $product->variant_group) {
                $items->push([
                    'id' => $product->id,
                    'name' => $product->fullName(),
                    'brand' => $product->brand,
                    'category' => $product->category?->name,
                    'price' => (float) $product->sale_price,
                    'max_price' => (float) $product->sale_price,
                    'stock' => (int) $product->quantity,
                    'description' => $product->description,
                    'new' => $product->created_at?->gte($newSince) ?? false,
                    'featured' => (bool) $product->featured,
                    'code' => $product->barcode,
                    'photos' => $photos(collect([$product])),
                    'variants' => [],
                    'sizes' => [],
                    'colors' => [],
                ]);

                continue;
            }

            if (isset($done[$product->variant_group])) {
                continue;
            }
            $done[$product->variant_group] = true;

            $all = Product::sortVariants($members->get($product->variant_group, collect([$product])));
            $inStock = $all->filter(fn (Product $p) => $available->has($p->id));
            // Fotos: primeiro as dos que têm estoque, depois as outras (a foto pode estar num tamanho esgotado).
            $ordered = $inStock->concat($all->reject(fn (Product $p) => $available->has($p->id)));

            $items->push([
                'id' => $inStock->first()->id,
                'name' => $product->baseName(),
                'brand' => $product->brand,
                'category' => $product->category?->name,
                'price' => (float) $inStock->min('sale_price'),
                'max_price' => (float) $inStock->max('sale_price'),
                'stock' => (int) $inStock->sum('quantity'),
                'description' => $all->pluck('description')->first(fn ($d) => filled($d)),
                'new' => $all->contains(fn (Product $p) => $p->created_at?->gte($newSince)),
                'featured' => $all->contains(fn (Product $p) => $p->featured),
                'code' => null,
                'photos' => $photos($ordered),
                'variants' => $all->map(fn (Product $p) => [
                    'id' => $p->id,
                    'size' => $p->size,
                    'color' => $p->color,
                    'price' => (float) $p->sale_price,
                    'stock' => $available->has($p->id) ? (int) $p->quantity : 0,
                ])->values()->all(),
                'sizes' => Product::sortSizes($all->pluck('size')),
                'colors' => $all->pluck('color')->filter()->unique(fn ($c) => mb_strtolower($c))->values()->all(),
            ]);
        }

        return $items;
    }

    public function whatsappNumber(?string $raw): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $raw);
        if (strlen($digits) < 10) {
            return null;
        }

        return strlen($digits) <= 11 ? '55'.$digits : $digits;
    }
}

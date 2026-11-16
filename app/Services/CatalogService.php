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

    public function whatsappNumber(?string $raw): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $raw);
        if (strlen($digits) < 10) {
            return null;
        }

        return strlen($digits) <= 11 ? '55'.$digits : $digits;
    }
}

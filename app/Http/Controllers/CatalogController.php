<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Product;
use App\Models\Setting;
use App\Services\CatalogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** Página pública do catálogo da loja. */
class CatalogController extends Controller
{
    public function show(Request $request, string $slug, CatalogService $catalog): Response
    {
        $company = $this->company($slug);

        return tenant()->run($company, function () use ($request, $company, $catalog, $slug) {
            abort_unless(Setting::get('catalog_enabled', '0') === '1', 404);

            $settings = $catalog->settings();
            $newSince = now()->subDays(14);

            $products = $catalog->products()->map(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->fullName(),
                'brand' => $p->brand,
                'category' => $p->category?->name,
                'price' => (float) $p->sale_price,
                'stock' => (int) $p->quantity,
                'description' => $p->description,
                'new' => $p->created_at?->gte($newSince) ?? false,
                'photos' => collect($p->photos ?? [])->keys()->map(fn ($i) => route('catalog.photo', [$slug, $p->id, $i]))->all(),
            ])->values();

            // Link direto de um produto (?p=12): a prévia no WhatsApp mostra a foto e o preço dele.
            $shared = $products->firstWhere('id', (int) $request->query('p'));

            return response(view('catalog.show', [
                'company' => $company,
                'slug' => $slug,
                'settings' => $settings,
                'whatsapp' => $catalog->whatsappNumber($settings['whatsapp']),
                'categories' => $products->pluck('category')->filter()->countBy()->sortKeys(),
                'products' => $products,
                'shared' => $shared,
                'logo' => $settings['logo'] ? route('catalog.image', [$slug, 'logo']).'?v='.substr(md5($settings['logo']), 0, 8) : null,
                'cover' => $settings['cover'] ? route('catalog.image', [$slug, 'capa']).'?v='.substr(md5($settings['cover']), 0, 8) : null,
                'paymentLabels' => collect(CatalogService::PAYMENTS)->only($settings['payments'])->all(),
                'meta' => [
                    'title' => $shared ? $shared['name'].' · '.$company->name : $company->name,
                    'description' => $shared
                        ? money($shared['price']).($shared['description'] ? ' · '.Str::limit($shared['description'], 120) : ' · Peça pelo WhatsApp.')
                        : ($settings['intro'] ?: 'Veja os produtos de '.$company->name.' e faça seu pedido pelo WhatsApp.'),
                    'image' => $shared['photos'][0] ?? $products->first(fn ($p) => $p['photos'])['photos'][0] ?? null,
                ],
            ])->render());
        });
    }

    public function photo(string $slug, int $product, int $index): Response
    {
        $company = $this->company($slug);

        return tenant()->run($company, function () use ($product, $index) {
            abort_unless(Setting::get('catalog_enabled', '0') === '1', 404);
            $item = Product::sellable()->where('in_catalog', true)->findOrFail($product);

            return $this->file(($item->photos ?? [])[$index] ?? null);
        });
    }

    /** Logo e capa da loja. */
    public function image(string $slug, string $kind): Response
    {
        $company = $this->company($slug);

        return tenant()->run($company, function () use ($kind) {
            return $this->file(Setting::get($kind === 'logo' ? 'catalog_logo' : 'catalog_cover'));
        });
    }

    private function file(?string $path): Response
    {
        abort_unless($path && Storage::disk('public')->exists($path), 404);

        return response()->file(Storage::disk('public')->path($path), ['Cache-Control' => 'public, max-age=86400']);
    }

    private function company(string $slug): Company
    {
        $company = Company::where('catalog_slug', strtolower($slug))->where('active', true)->first();
        abort_unless($company !== null, 404);

        return $company;
    }
}

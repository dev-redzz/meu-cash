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
            $products = $catalog->items(fn (Product $p, int $i) => route('catalog.photo', [$slug, $p->id, $i]))->values();

            // Link direto de um produto (?p=12): a prévia no WhatsApp mostra a foto e o preço dele.
            $wanted = (int) $request->query('p');
            $shared = $products->first(fn ($p) => $p['id'] === $wanted || collect($p['variants'])->contains('id', $wanted));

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

    /**
     * Pedido da sacola: fica guardado no sistema para a loja confirmar (e virar venda).
     * O cliente já foi para o WhatsApp; aqui só registramos, com preços e estoque recalculados no servidor.
     */
    public function order(Request $request, string $slug): \Illuminate\Http\JsonResponse
    {
        $company = $this->company($slug);

        return tenant()->run($company, function () use ($request) {
            abort_unless(Setting::get('catalog_enabled', '0') === '1', 404);

            $data = $request->validate([
                'ref' => ['required', 'string', 'regex:/^[A-Z0-9]{4,8}$/'],
                'name' => ['nullable', 'string', 'max:80'],
                'phone' => ['nullable', 'string', 'max:20'],
                'delivery' => ['nullable', 'string', 'max:20'],
                'address' => ['nullable', 'string', 'max:200'],
                'payment' => ['nullable', 'string', 'max:40'],
                'note' => ['nullable', 'string', 'max:200'],
                'items' => ['required', 'array', 'min:1', 'max:60'],
                'items.*.id' => ['required', 'integer'],
                'items.*.qty' => ['required', 'integer', 'min:1', 'max:999'],
            ]);

            // O mesmo pedido enviado duas vezes (clique duplo, internet ruim) é guardado uma vez só.
            if (\App\Models\CatalogOrder::where('ref', $data['ref'])->where('created_at', '>=', now()->subDay())->exists()) {
                return response()->json(['ok' => true]);
            }

            $products = Product::sellable()->where('in_catalog', true)->whereIn('id', collect($data['items'])->pluck('id'))->get()->keyBy('id');
            $items = collect($data['items'])
                ->filter(fn ($row) => $products->has($row['id']))
                ->map(function ($row) use ($products) {
                    $p = $products->get($row['id']);

                    return ['product_id' => $p->id, 'name' => $p->fullName(), 'qty' => (int) $row['qty'], 'price' => (float) $p->sale_price, 'total' => round((float) $p->sale_price * (int) $row['qty'], 2)];
                })->values();
            abort_if($items->isEmpty(), 422, 'Nenhum produto disponível no pedido.');

            $order = \App\Models\CatalogOrder::create([
                'ref' => $data['ref'],
                'customer_name' => $data['name'] ?? null,
                'customer_phone' => preg_replace('/\D/', '', (string) ($data['phone'] ?? '')) ?: null,
                'delivery' => ($data['delivery'] ?? '') === 'Entrega' ? 'entrega' : 'retirada',
                'address' => $data['address'] ?? null,
                'payment' => $data['payment'] ?? null,
                'note' => $data['note'] ?? null,
                'items' => $items->all(),
                'total' => $items->sum('total'),
                'ip' => $request->ip(),
            ]);

            app(\App\Services\NotificationService::class)->notifyCatalogOrder($order);

            return response()->json(['ok' => true]);
        });
    }

    public function photo(string $slug, int $product, int $index): Response
    {
        $company = $this->company($slug);

        return tenant()->run($company, function () use ($product, $index) {
            abort_unless(Setting::get('catalog_enabled', '0') === '1', 404);
            // Qualquer produto do catálogo (a foto da grade pode estar num tamanho que esgotou).
            $item = Product::where('in_catalog', true)->where('status', '!=', \App\Enums\ProductStatus::Cancelado->value)->findOrFail($product);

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

<?php

namespace App\Http\Controllers\Tools;

use App\Enums\CategoryType;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\CatalogService;
use App\Support\DocumentLogo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Ferramentas › Catálogo em PDF: a loja escolhe as categorias e o navegador monta um PDF
 * com foto, nome e preço para mandar no WhatsApp. O PDF é feito no navegador (jsPDF),
 * porque as fotos podem ser PNG/WebP e o servidor não tem GD para colocá-las no dompdf.
 */
class CatalogPdfController extends Controller
{
    public const MAX_ITEMS = 300;

    public function index(CatalogService $catalog): View
    {
        $counts = Product::sellable()->where('sale_price', '>', 0)
            ->selectRaw('category_id, count(*) as total')->groupBy('category_id')->pluck('total', 'category_id');

        $categories = Category::ofType(CategoryType::Produto)->orderBy('name')->get()
            ->map(fn (Category $c) => ['id' => $c->id, 'name' => $c->name, 'total' => (int) ($counts[$c->id] ?? 0)])
            ->filter(fn ($c) => $c['total'] > 0)->values();

        $settings = $catalog->settings();

        return view('tools.catalog-pdf', [
            'categories' => $categories,
            'withoutCategory' => (int) ($counts[''] ?? $counts[null] ?? 0),
            'total' => (int) $counts->sum(),
            'hasOnline' => $settings['enabled'] && $settings['slug'],
            'hasWhatsapp' => filled($catalog->whatsappNumber($settings['whatsapp'])),
        ]);
    }

    public function data(Request $request, CatalogService $catalog): JsonResponse
    {
        $data = $request->validate([
            'categories' => ['nullable', 'array'],
            'categories.*' => ['integer'],
            'online_only' => ['nullable', 'boolean'],
            'photo_only' => ['nullable', 'boolean'],
        ]);

        $ids = collect($data['categories'] ?? [])->map(fn ($id) => (int) $id);
        $products = Product::sellable()
            ->where('sale_price', '>', 0)
            ->when($ids->isNotEmpty(), fn ($q) => $q->where(fn ($w) => $w
                ->whereIn('category_id', $ids->filter()->all())
                ->when($ids->contains(0), fn ($n) => $n->orWhereNull('category_id'))))
            ->when($request->boolean('online_only'), fn ($q) => $q->where('in_catalog', true))
            ->with('category:id,name')
            ->get();

        $items = $catalog->items(fn (Product $p, int $i) => route('photos.show', array_values($p->photos ?? [])[$i]), 14, $products)
            ->when($request->boolean('photo_only'), fn ($c) => $c->filter(fn ($item) => ! empty($item['photos'])))
            ->sortBy([['category', 'asc'], ['name', 'asc']], SORT_NATURAL | SORT_FLAG_CASE)
            ->take(self::MAX_ITEMS)
            ->map(fn (array $item) => [
                'name' => $item['name'],
                'brand' => $item['brand'],
                'category' => $item['category'] ?: 'Outros',
                'price' => $item['price'],
                'max_price' => $item['max_price'],
                'photo' => $item['photos'][0] ?? null,
                'sizes' => collect($item['variants'])->where('stock', '>', 0)->pluck('size')->filter()->unique()->values()->all(),
                'colors' => collect($item['variants'])->where('stock', '>', 0)->pluck('color')->filter()->unique(fn ($c) => mb_strtolower($c))->values()->all(),
                'extra' => $item['description'] ? mb_strimwidth(preg_replace('/\s+/', ' ', $item['description']), 0, 90, '…') : null,
            ])->values();

        $settings = $catalog->settings();
        $company = tenant()->company();
        $whatsapp = $catalog->whatsappNumber($settings['whatsapp']);
        $logo = DocumentLogo::path() ? ['src' => DocumentLogo::dataUri(), 'bg' => DocumentLogo::background()] : null;

        return response()->json([
            'store' => [
                'name' => $company?->name ?? 'Minha loja',
                'whatsapp' => $whatsapp ? self::phone($whatsapp) : null,
                'whatsapp_link' => $whatsapp ? 'https://wa.me/'.$whatsapp : null,
                'link' => $settings['enabled'] && $settings['slug'] ? route('catalog.show', $settings['slug']) : null,
                'instagram' => $settings['instagram'],
                'color' => $settings['color'],
                'on_color' => $settings['on_color'],
                'logo' => $logo,
            ],
            'date' => now()->format('d/m/Y'),
            'items' => $items,
        ]);
    }

    /** 5599981234567 → (99) 98123-4567 */
    private static function phone(string $digits): string
    {
        $d = str_starts_with($digits, '55') && strlen($digits) > 11 ? substr($digits, 2) : $digits;

        return strlen($d) === 11 ? sprintf('(%s) %s-%s', substr($d, 0, 2), substr($d, 2, 5), substr($d, 7))
            : (strlen($d) === 10 ? sprintf('(%s) %s-%s', substr($d, 0, 2), substr($d, 2, 4), substr($d, 6)) : $digits);
    }
}

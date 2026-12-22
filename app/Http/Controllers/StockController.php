<?php

namespace App\Http\Controllers;

use App\Enums\CategoryType;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $request->only(['q', 'category_id', 'brand', 'status', 'min_price', 'max_price', 'date_from', 'date_to', 'repor', 'parados']);

        $products = Product::filter($filters)
            ->when(empty($filters['status']), fn ($q) => $q->where('status', '!=', ProductStatus::Cancelado->value))
            ->get()
            // Status, nome e, dentro da grade, cor e tamanho em ordem (P, M, G... e 36, 38, 40...).
            ->sortBy(fn (Product $p) => [
                match ($p->status) { ProductStatus::Disponivel => 1, ProductStatus::Reservado => 2, ProductStatus::Manutencao => 3, ProductStatus::Vendido => 4, default => 5 },
                mb_strtolower($p->name), mb_strtolower((string) $p->color), Product::sizeRank($p->size),
            ])
            ->values();

        $byStatus = [];
        foreach (ProductStatus::cases() as $status) {
            $group = $products->filter(fn ($p) => $p->status === $status);
            $byStatus[$status->value] = [
                'status' => $status,
                'items' => $group->count(),
                'units' => $status === ProductStatus::Vendido ? $group->sum(fn ($p) => $p->initial_quantity - $p->quantity) : $group->sum('quantity'),
            ];
        }

        $inStock = $products->filter(fn ($p) => in_array($p->status->value, ProductStatus::inStock(), true) && $p->quantity > 0);
        $totals = [
            'units' => $inStock->sum('quantity'),
            'invested' => $inStock->sum(fn ($p) => $p->stockInvested()),
            'sale_value' => $inStock->sum(fn ($p) => $p->stockSaleValue()),
        ];
        $totals['potential'] = $totals['sale_value'] - $totals['invested'];

        // A lista mostra 50 por página; os totais acima continuam somando todos os produtos do filtro.
        $page = \Illuminate\Pagination\Paginator::resolveCurrentPage();
        $list = new \Illuminate\Pagination\LengthAwarePaginator($products->forPage($page, 50)->values(), $products->count(), 50, $page, [
            'path' => $request->url(), 'query' => $request->query(),
        ]);
        $list->getCollection()->loadMissing('category');

        return view('stock.index', [
            'stale' => $this->stale(),
            'products' => $list,
            'byStatus' => $byStatus,
            'totals' => $totals,
            'filters' => $filters,
            'categories' => Category::ofType(CategoryType::Produto)->get(),
            'brands' => Product::whereNotNull('brand')->distinct()->orderBy('brand')->pluck('brand'),
        ]);
    }

    /** Produtos parados: quantos há em cada faixa (30, 60 e 90 dias sem vender) e os mais antigos. */
    private function stale(): array
    {
        $candidates = Product::stale(30)->get();
        if ($candidates->isEmpty()) {
            return ['groups' => [30 => 0, 60 => 0, 90 => 0], 'items' => collect(), 'invested' => 0.0];
        }

        $last = \App\Models\SaleItem::query()->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->whereIn('sale_items.product_id', $candidates->pluck('id'))->where('sales.status', 'concluida')
            ->groupBy('sale_items.product_id')->selectRaw('sale_items.product_id, MAX(sales.sale_date) as last')->pluck('last', 'product_id');

        $items = $candidates->map(function (Product $p) use ($last) {
            $since = isset($last[$p->id]) ? \Illuminate\Support\Carbon::parse($last[$p->id]) : $p->created_at;
            $p->setAttribute('stale_days', (int) $since->diffInDays(today()));
            $p->setAttribute('never_sold', ! isset($last[$p->id]));

            return $p;
        })->sortByDesc('stale_days')->values();

        return [
            'groups' => [
                30 => $items->filter(fn ($p) => $p->stale_days < 60)->count(),
                60 => $items->filter(fn ($p) => $p->stale_days >= 60 && $p->stale_days < 90)->count(),
                90 => $items->filter(fn ($p) => $p->stale_days >= 90)->count(),
            ],
            'items' => $items->take(8),
            'invested' => round($items->sum(fn ($p) => $p->stockInvested()), 2),
        ];
    }

    /** Inventário pelo leitor: bipa (ou digita) cada produto e compara o contado com o sistema. */
    public function inventory(): View
    {
        $products = Product::whereIn('status', ProductStatus::inStock())->orderBy('name')->get()->map(fn (Product $p) => [
            'id' => $p->id,
            'name' => $p->fullName(),
            'expected' => (int) $p->quantity,
            'barcode' => $p->barcode,
            'codes' => array_values(array_filter(array_map(fn ($v) => preg_replace('/\s+/', '', (string) $v), $p->extra ?? []))),
        ])->values();

        return view('stock.inventory', ['products' => $products]);
    }

    /** Aplica a contagem: cada produto contado fica com a quantidade contada. */
    public function applyInventory(Request $request, \App\Services\ProductService $service): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validate(['counts' => ['required', 'array', 'max:5000'], 'counts.*' => ['integer', 'min:0', 'max:100000']]);
        if (! $request->user()->isAdmin()) {
            $diffs = collect($data['counts'])->filter(fn ($n, $id) => ($p = Product::find((int) $id)) && (int) $p->quantity !== (int) $n);
            if ($diffs->isEmpty()) {
                return redirect()->route('stock.index')->with('success', 'Inventário conferido: tudo bateu com o sistema.');
            }
            app(\App\Services\ApprovalService::class)->request($request->user(), 'estoque',
                'Inventário com diferença em '.$diffs->count().' '.($diffs->count() === 1 ? 'produto' : 'produtos'), ['kind' => 'inventario', 'counts' => $diffs->all()]);

            return redirect()->route('stock.index')->with('success', 'Contagem enviada ao dono. O estoque muda quando ele aprovar.');
        }

        $changed = 0;
        foreach ($data['counts'] as $id => $counted) {
            if ($product = Product::find((int) $id)) {
                $changed += $service->adjustStock($product, (int) $counted) !== 0 ? 1 : 0;
            }
        }

        return redirect()->route('stock.index')->with('success', $changed
            ? "Inventário aplicado: {$changed} ".($changed === 1 ? 'produto ajustado' : 'produtos ajustados').'. Veja no histórico de cada produto.'
            : 'Inventário conferido: tudo bateu com o sistema.');
    }
}

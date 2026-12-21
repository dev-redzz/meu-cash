<?php

namespace App\Http\Controllers;

use App\Enums\CategoryType;
use App\Enums\ProductStatus;
use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(private readonly ProductService $products)
    {
    }

    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'category_id', 'brand', 'status', 'min_price', 'max_price', 'date_from', 'date_to', 'repor', 'parados']);

        $view = $request->query('view') === 'grade' ? 'grade' : 'lista';

        $products = Product::with('category')->filter($filters)->latest('id')->paginate($view === 'grade' ? 24 : 20)->withQueryString();

        // Grade: a foto fica num tamanho só; os outros mostram a dela na lista (uma consulta para a página toda).
        $groups = $products->getCollection()->filter(fn (Product $p) => ! $p->photos && $p->variant_group)->pluck('variant_group')->unique();
        if ($groups->isNotEmpty()) {
            $shared = Product::whereIn('variant_group', $groups)->get(['id', 'variant_group', 'photos'])
                ->filter(fn (Product $p) => ! empty($p->photos))
                ->unique('variant_group')
                ->mapWithKeys(fn (Product $p) => [$p->variant_group => $p->photoUrls()[0]]);
            $products->getCollection()->each(fn (Product $p) => $p->setAttribute('shared_photo', $p->photos ? null : $shared->get($p->variant_group)));
        }

        $statusCounts = Product::filter(collect($filters)->except('status')->all())
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $inStock = Product::inStock()->get(['purchase_price', 'expenses_total', 'sale_price', 'initial_quantity', 'quantity']);

        return view('products.index', [
            'products' => $products,
            'filters' => $filters,
            'view' => $view,
            'statusCounts' => $statusCounts,
            'lowStockCount' => Product::lowStock()->count(),
            'stats' => [
                'products' => Product::count(),
                'units' => (int) $inStock->sum('quantity'),
                'invested' => $inStock->sum(fn ($p) => $p->stockInvested()),
                'sale_value' => $inStock->sum(fn ($p) => $p->stockSaleValue()),
            ],
            'categories' => Category::ofType(CategoryType::Produto)->get(),
            'brands' => Product::whereNotNull('brand')->distinct()->orderBy('brand')->pluck('brand'),
        ]);
    }

    public function create(): View
    {
        return view('products.form', [
            'product' => new Product(['status' => ProductStatus::Disponivel, 'quantity' => 1, 'purchase_date' => now()]),
            'categories' => Category::ofType(CategoryType::Produto)->get(),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = $this->products->create($request->validated(), $request->file('photos', []));

        return redirect()->route('products.show', $product)->with('success', 'Produto cadastrado.');
    }

    public function show(Product $product): View
    {
        $product->load(['category', 'expenses', 'saleItems.sale.customer']);

        $waits = $product->waits()->with('customer')->orderByRaw('notified_at IS NOT NULL')->latest('id')->limit(50)->get();
        $showWaits = $product->quantity <= 0 || $waits->isNotEmpty();

        return view('products.show', [
            'insights' => $this->insights($product),
            'timeline' => $this->timeline($product),
            'priceHistory' => $this->priceHistory($product),
            'product' => $product,
            'grade' => $product->isVariant() ? $product->gradeProducts() : collect(),
            'waits' => $waits,
            'showWaits' => $showWaits,
            'waitCustomers' => $showWaits ? \App\Models\Customer::orderBy('name')->get(['id', 'name', 'whatsapp']) : collect(),
        ]);
    }

    /** Lucro líquido por unidade, quanto o estoque dura e a última venda. */
    private function insights(Product $product): array
    {
        $feeRate = \App\Support\CardFees::averageRate();
        $price = (float) $product->sale_price;
        $cost = $product->unitCost();
        $fee = round($price * $feeRate / 100, 2);
        $since = now()->subDays(30)->toDateString();
        $sold30 = (int) \App\Models\SaleItem::query()->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sale_items.product_id', $product->id)->where('sales.status', 'concluida')
            ->where('sales.sale_date', '>=', $since)->sum('sale_items.quantity');
        $perDay = $sold30 / 30;
        $days = $perDay > 0 ? (int) floor($product->quantity / $perDay) : null;
        $last = $product->lastSoldAt();

        return [
            'net' => round($price - $cost - $fee, 2),
            'cost' => $cost,
            'fee' => $fee,
            'feeRate' => $feeRate,
            'perDay' => $perDay,
            'days' => $days,
            'restockBy' => $days !== null ? now()->addDays(max(0, $days - 3)) : null,
            'lastSold' => $last,
            'staleDays' => $last ? (int) $last->diffInDays(today()) : (int) $product->created_at?->diffInDays(today()),
        ];
    }

    /** Linha do tempo: cadastro, entradas, vendas, trocas, perdas, ajustes e preço. Mais recente primeiro. */
    private function timeline(Product $product): \Illuminate\Support\Collection
    {
        $rows = collect();

        foreach (\App\Models\ProductEvent::with('user')->where('product_id', $product->id)->latest('id')->limit(100)->get() as $e) {
            $rows->push((object) match ($e->type) {
                'cadastro' => ['at' => $e->created_at, 'kind' => 'cadastro', 'icon' => 'plus', 'title' => 'Cadastrado', 'text' => 'com '.$e->quantity.' un. a '.money($e->new_value), 'qty' => $e->quantity, 'user' => $e->user?->firstName(), 'url' => null],
                'entrada' => ['at' => $e->created_at, 'kind' => 'entrada', 'icon' => 'box', 'title' => 'Entrada de mercadoria', 'text' => money($e->new_value).' por unidade', 'qty' => $e->quantity, 'user' => $e->user?->firstName(), 'url' => null],
                'perda' => ['at' => $e->created_at, 'kind' => 'perda', 'icon' => 'alert', 'title' => 'Perda · '.$e->reasonLabel(), 'text' => trim(($e->note ? $e->note.' · ' : '').'custo perdido '.money($e->new_value)), 'qty' => $e->quantity, 'user' => $e->user?->firstName(), 'url' => null],
                'ajuste' => ['at' => $e->created_at, 'kind' => 'ajuste', 'icon' => 'layers', 'title' => 'Ajuste de estoque', 'text' => $e->note, 'qty' => $e->quantity, 'user' => $e->user?->firstName(), 'url' => null],
                'preco' => ['at' => $e->created_at, 'kind' => 'preco', 'icon' => 'tag', 'title' => 'Preço alterado', 'text' => money($e->old_value).' → '.money($e->new_value), 'qty' => null, 'user' => $e->user?->firstName(), 'url' => null],
                default => ['at' => $e->created_at, 'kind' => $e->type, 'icon' => 'note', 'title' => $e->type, 'text' => $e->note, 'qty' => $e->quantity, 'user' => $e->user?->firstName(), 'url' => null],
            });
        }

        foreach ($product->saleItems as $item) {
            if ($item->sale) {
                $at = $item->sale->sale_date->copy()->setTimeFrom($item->sale->created_at ?? now()->startOfDay());
                $rows->push((object) ['at' => $at, 'kind' => 'venda', 'icon' => 'cart', 'title' => 'Vendido · '.$item->sale->code, 'text' => $item->sale->customerName().' · '.money($item->total), 'qty' => -$item->quantity, 'user' => null, 'url' => route('sales.show', $item->sale), 'canceled' => $item->sale->status->value !== 'concluida']);
            }
        }

        $exchanges = \App\Models\SaleExchange::with('sale', 'user')->where(fn ($q) => $q
            ->where('returned', 'like', '%"product_id":'.$product->id.',%')->orWhere('added', 'like', '%"product_id":'.$product->id.',%'))->latest('id')->limit(30)->get();
        foreach ($exchanges as $x) {
            $back = collect($x->returned)->where('product_id', $product->id)->sum('quantity');
            $out = collect($x->added)->where('product_id', $product->id)->sum('quantity');
            if ($back) {
                $rows->push((object) ['at' => $x->created_at, 'kind' => 'troca', 'icon' => 'refresh', 'title' => 'Troca · cliente devolveu', 'text' => $x->sale?->code, 'qty' => (int) $back, 'user' => $x->user?->firstName(), 'url' => $x->sale ? route('sales.show', $x->sale) : null]);
            }
            if ($out) {
                $rows->push((object) ['at' => $x->created_at, 'kind' => 'troca', 'icon' => 'refresh', 'title' => 'Troca · cliente levou', 'text' => $x->sale?->code, 'qty' => -(int) $out, 'user' => $x->user?->firstName(), 'url' => $x->sale ? route('sales.show', $x->sale) : null]);
            }
        }

        return $rows->sortByDesc(fn ($r) => $r->at?->timestamp ?? 0)->values()->take(60);
    }

    /** Pontos do gráfico de preço: preço no cadastro, cada mudança e o preço de hoje. */
    private function priceHistory(Product $product): array
    {
        $changes = \App\Models\ProductEvent::where('product_id', $product->id)->whereIn('type', ['cadastro', 'preco'])->oldest('id')->get();
        $points = [];
        foreach ($changes as $e) {
            if ($e->type === 'preco' && ! $points) {
                $points[] = ['date' => $product->created_at->format('d/m/y'), 'price' => (float) $e->old_value];
            }
            $points[] = ['date' => $e->created_at->format('d/m/y'), 'price' => (float) $e->new_value];
        }
        if (! $points || end($points)['price'] !== (float) $product->sale_price) {
            $points[] = ['date' => 'hoje', 'price' => (float) $product->sale_price];
        } else {
            $points[count($points) - 1]['date'] .= ' (atual)';
        }

        return count($points) >= 3 || (count($points) === 2 && $points[0]['price'] !== $points[1]['price']) ? $points : [];
    }

    /** Perda ou quebra: tira do estoque com o motivo. */
    public function loss(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'loss_quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'loss_reason' => ['required', \Illuminate\Validation\Rule::in(array_keys(\App\Models\ProductEvent::REASONS))],
            'loss_note' => ['nullable', 'string', 'max:255'],
        ], [], ['loss_quantity' => 'quantidade', 'loss_reason' => 'motivo']);

        if (! $request->user()->isAdmin()) {
            app(\App\Services\ApprovalService::class)->request($request->user(), 'estoque',
                "Perda de {$data['loss_quantity']} un. de {$product->fullName()} (".\App\Models\ProductEvent::REASONS[$data['loss_reason']].')',
                ['kind' => 'perda', 'product_id' => $product->id, 'quantity' => (int) $data['loss_quantity'], 'reason' => $data['loss_reason'], 'note' => $data['loss_note'] ?? null]);

            return redirect()->route('products.show', $product)->with('success', 'Pedido enviado ao dono. A perda sai do estoque quando ele aprovar.');
        }

        $this->products->loss($product, (int) $data['loss_quantity'], $data['loss_reason'], $data['loss_note'] ?? null);

        return redirect()->route('products.show', $product)->with('success', "Perda de {$data['loss_quantity']} un. registrada.");
    }

    public function edit(Product $product): View
    {
        return view('products.form', [
            'product' => $product,
            'categories' => Category::ofType(CategoryType::Produto)->get(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $this->products->update($product, $request->validated(), $request->file('photos', []), $request->input('remove_photos', []));

        return redirect()->route('products.show', $product)->with('success', 'Produto atualizado.');
    }

    public function restock(Request $request, Product $product): RedirectResponse
    {
        $request->merge(['unit_cost' => to_decimal($request->input('unit_cost'))]);
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'unit_cost' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'register_cash' => ['nullable', 'boolean'],
        ], [], ['quantity' => 'quantidade', 'unit_cost' => 'custo por unidade']);

        $this->products->restock($product, (int) $data['quantity'], (float) $data['unit_cost'], $request->boolean('register_cash'));

        return redirect()->route('products.show', $product)->with('success', "Entrada de {$data['quantity']} un. registrada.");
    }

    /** Acrescenta um tamanho ou cor à grade do produto. */
    public function addVariant(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'size' => ['nullable', 'string', 'max:20', 'required_without:color'],
            'color' => ['nullable', 'string', 'max:30'],
            'quantity' => ['required', 'integer', 'min:0', 'max:100000'],
            'register_cash' => ['nullable', 'boolean'],
        ], ['size.required_without' => 'Informe o tamanho ou a cor.'], ['size' => 'tamanho', 'color' => 'cor', 'quantity' => 'quantidade']);

        $size = filled($data['size'] ?? null) ? trim($data['size']) : null;
        $color = filled($data['color'] ?? null) ? trim($data['color']) : null;

        $exists = $product->gradeProducts()->first(fn (Product $p) => mb_strtolower((string) $p->size) === mb_strtolower((string) $size)
            && mb_strtolower((string) $p->color) === mb_strtolower((string) $color));
        if ($exists) {
            return back()->withErrors(['size' => 'Esse tamanho e cor já existe na grade.'], 'variant')->withInput();
        }

        // Produto comum virando grade: primeiro ele ganha o próprio tamanho/cor.
        if (! $product->isVariant() && blank($product->size) && blank($product->color)) {
            $current = ['size' => trim((string) $request->input('current_size')) ?: null, 'color' => trim((string) $request->input('current_color')) ?: null];
            if (! $current['size'] && ! $current['color']) {
                return back()->withErrors(['current_size' => 'Informe o tamanho ou a cor deste produto que você já tem.'], 'variant')->withInput();
            }
            if (mb_strtolower((string) $current['size']) === mb_strtolower((string) $size) && mb_strtolower((string) $current['color']) === mb_strtolower((string) $color)) {
                return back()->withErrors(['size' => 'O novo tamanho/cor precisa ser diferente do atual.'], 'variant')->withInput();
            }
            $product->update(['size' => mb_substr((string) $current['size'], 0, 20) ?: null, 'color' => mb_substr((string) $current['color'], 0, 30) ?: null]);
        }

        $new = $this->products->addVariant($product, ['size' => $size, 'color' => $color, 'quantity' => (int) $data['quantity']], $request->boolean('register_cash'));

        return redirect()->route('products.show', $new)->with('success', $new->variantLabel().' adicionado à grade.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->saleItems()->exists()) {
            return back()->with('error', 'Este produto já aparece em vendas. Altere o status para "Cancelado" em vez de excluir.');
        }

        $snapshot = $this->products->delete($product);
        app(\App\Services\UndoService::class)->flash($snapshot, 'Produto excluído.');

        return redirect()->route('products.index');
    }
}

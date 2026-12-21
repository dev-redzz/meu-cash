<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Http\Requests\SaleRequest;
use App\Http\Requests\SaleUpdateRequest;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\SaleService;
use App\Support\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function __construct(private readonly SaleService $sales)
    {
    }

    public function index(Request $request): View
    {
        $period = Period::fromRequest($request, 'mes');

        $query = Sale::with('customer')
            ->whereBetween('sale_date', [$period->startDate(), $period->endDate()])
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->input('payment_method'), fn ($q, $v) => $q->where('payment_method', $v))
            ->when($request->input('q'), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('code', 'like', "%{$term}%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$term}%"))
                ->orWhereHas('items', fn ($i) => $i->where('description', 'like', "%{$term}%"))));

        $completed = (clone $query)->where('status', SaleStatus::Concluida->value);
        $totals = [
            'count' => (clone $completed)->count(),
            'revenue' => (float) (clone $completed)->sum('total'),
            'profit' => (float) (clone $completed)->sum('profit'),
        ];

        return view('sales.index', [
            'sales' => $query->latest('sale_date')->latest('id')->paginate(20)->withQueryString(),
            'period' => $period,
            'totals' => $totals,
        ]);
    }

    public function create(Request $request): View
    {
        $products = Product::sortVariants(Product::sellable()->get())->sortBy(fn (Product $p) => mb_strtolower($p->name), SORT_NATURAL)->values()->map(fn (Product $p) => [
            'id' => $p->id,
            'name' => $p->fullName(),
            'price' => (float) $p->sale_price,
            'stock' => $p->quantity,
            'cost' => $p->unitCost(),
            'barcode' => $p->barcode,
            // IMEI e outros campos da loja também servem para bipar.
            'codes' => array_values(array_filter(array_map(fn ($v) => preg_replace('/\s+/', '', (string) $v), $p->extra ?? []))),
        ]);

        // Venda a partir de um orçamento: os itens, o cliente e o desconto já vêm preenchidos.
        $quote = $request->integer('orcamento') ? \App\Models\Quote::with('items')->open()->find($request->integer('orcamento')) : null;
        $quoteItems = null;
        $quoteWarnings = [];
        if ($quote) {
            $available = $products->keyBy('id');
            $quoteItems = $quote->items->map(function ($item) use ($available, &$quoteWarnings) {
                $p = $item->product_id ? $available->get($item->product_id) : null;
                if ($item->product_id && (! $p || $p['stock'] < $item->quantity)) {
                    $quoteWarnings[] = $item->description.($p ? ': só '.$p['stock'].' em estoque' : ': sem estoque, entrou como item avulso');
                }

                return [
                    'product_id' => $p ? $item->product_id : '',
                    'description' => $p ? '' : $item->description,
                    'quantity' => $p ? min($item->quantity, $p['stock']) : $item->quantity,
                    'unit_price' => number_format((float) $item->unit_price, 2, ',', ''),
                ];
            })->all();
        }

        return view('sales.create', [
            'quote' => $quote,
            'quoteItems' => $quoteItems,
            'quoteWarnings' => $quoteWarnings,
            'customers' => Customer::orderBy('name')->get(['id', 'name', 'whatsapp', 'phone']),
            'products' => $products,
            'sellers' => User::where('company_id', tenant_id())->where('active', true)->orderBy('name')->get(['id', 'name', 'commission_rate']),
            'methods' => PaymentMethod::options(),
            'fees' => \App\Support\CardFees::config(),
            'maxDiscount' => (float) \App\Models\Setting::get('max_discount'),
            'followupDays' => (int) \App\Models\Setting::get('followup_days'),
            'receivingMethods' => PaymentMethod::receiving(),
            'selectedCustomer' => $request->integer('customer_id') ?: $quote?->customer_id,
            'selectedProduct' => $request->integer('product_id') ?: null,
        ]);
    }

    public function store(SaleRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if (! $request->user()->isAdmin()) {
            $data['user_id'] = $request->user()->id;
        }

        // Desconto acima do limite: funcionário só confirma com a aprovação do dono.
        $subtotal = collect($data['items'])->sum(fn ($i) => (float) $i['unit_price'] * (int) $i['quantity']);
        $percent = $subtotal > 0 ? (float) $data['discount'] / $subtotal * 100 : 0;
        $limit = (float) \App\Models\Setting::get('max_discount');
        $approved = null;
        if (! $request->user()->isAdmin() && $percent > $limit + 0.01) {
            $approved = \Illuminate\Support\Facades\DB::transaction(fn () => app(\App\Services\ApprovalService::class)->useDiscount($request->integer('approval_id') ?: null, $request->user(), $percent));
            if (! $approved) {
                return back()->withInput()->withErrors(['discount' => 'Desconto de '.number_format($percent, 1, ',', '.').'% passa do limite de '.number_format($limit, 0, ',', '.').'%. Peça a aprovação do dono.']);
            }
        }

        $sale = $this->sales->create($data);
        if ($approved) {
            \App\Services\AuditService::log('venda_editada', 'Desconto de '.number_format($percent, 1, ',', '.').'% aprovado por '.($approved->decider?->firstName() ?? 'administrador'), $sale);
        }

        if ($request->integer('quote_id') && ($quote = \App\Models\Quote::open()->find($request->integer('quote_id')))) {
            app(\App\Services\QuoteService::class)->convert($quote, $sale);
        }

        $fiscal = app(\App\Services\Fiscal\InvoiceService::class);
        if ($fiscal->autoEnabled()) {
            \Illuminate\Support\defer(fn () => $fiscal->emitQuietly($sale->fresh()));
        }

        return redirect()->route('sales.show', $sale)->with('success', "Venda {$sale->code} registrada.");
    }

    public function show(Sale $sale): View
    {
        $sale->load(['customer', 'user', 'items.product', 'installments', 'payments.installment', 'invoices', 'exchanges.user']);
        $fiscal = app(\App\Services\Fiscal\InvoiceService::class);

        $invoice = $sale->invoices->first();
        if ($invoice && $invoice->status === 'pendente' && $invoice->provider_id && $invoice->updated_at->lt(now()->subSeconds(3))) {
            try {
                $invoice = $fiscal->refresh($invoice);
            } catch (\Throwable) {
            }
        }

        return view('sales.show', [
            'history' => \App\Models\AuditLog::with('user')->where('auditable_type', $sale->getMorphClass())->where('auditable_id', $sale->id)->latest('id')->limit(30)->get(),
            'sale' => $sale,
            'receivingMethods' => PaymentMethod::receiving(),
            'invoice' => $invoice,
            'fiscalReady' => $fiscal->ready(),
            'fiscalIssues' => $invoice || ! $fiscal->ready() ? [] : $fiscal->productIssues($sale),
        ]);
    }

    public function edit(Sale $sale): View
    {
        return view('sales.edit', ['sale' => $sale, 'customers' => Customer::orderBy('name')->get(['id', 'name'])]);
    }

    public function update(SaleUpdateRequest $request, Sale $sale): RedirectResponse
    {
        $this->sales->update($sale, $request->validated());

        return redirect()->route('sales.show', $sale)->with('success', 'Venda atualizada.');
    }

    public function cancel(Sale $sale): RedirectResponse
    {
        $this->sales->cancel($sale);
        $warning = app(\App\Services\Fiscal\InvoiceService::class)->cancelForSale($sale);

        $redirect = redirect()->route('sales.show', $sale)->with('success', 'Venda cancelada. O estoque voltou e o dinheiro dela saiu do caixa.');

        return $warning ? $redirect->with('error', $warning) : $redirect;
    }

    public function destroy(Sale $sale): RedirectResponse
    {
        if ($sale->invoices()->where('status', 'autorizado')->exists()) {
            return back()->with('error', 'Esta venda tem nota fiscal autorizada. Cancele a venda (a nota é cancelada junto) em vez de excluir.');
        }

        $code = $sale->code;
        $this->sales->delete($sale);

        return redirect()->route('sales.index')->with('success', "Venda {$code} excluída. O estoque voltou e o dinheiro dela saiu do caixa.");
    }
}

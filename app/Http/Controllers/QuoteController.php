<?php

namespace App\Http\Controllers;

use App\Http\Requests\QuoteRequest;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Quote;
use App\Services\AuditService;
use App\Services\QuoteService;
use App\Services\WhatsAppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Orçamentos: monta, manda no WhatsApp e, se o cliente aceitar, vira venda. */
class QuoteController extends Controller
{
    public const FILTERS = ['abertos' => 'Abertos', 'vencidos' => 'Vencidos', 'convertidos' => 'Viraram venda', 'recusados' => 'Recusados', 'todos' => 'Todos'];

    public function __construct(private readonly QuoteService $quotes)
    {
    }

    public function index(Request $request): View
    {
        $filter = array_key_exists((string) $request->query('status'), self::FILTERS) ? $request->query('status') : 'abertos';
        $today = today()->toDateString();

        $query = Quote::with('customer')
            ->when($filter === 'abertos', fn ($q) => $q->open()->whereDate('valid_until', '>=', $today))
            ->when($filter === 'vencidos', fn ($q) => $q->open()->whereDate('valid_until', '<', $today))
            ->when($filter === 'convertidos', fn ($q) => $q->where('status', 'convertido'))
            ->when($filter === 'recusados', fn ($q) => $q->where('status', 'recusado'))
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($w) => $w->where('code', 'like', "%{$term}%")
                ->orWhere('customer_name', 'like', "%{$term}%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$term}%"))));

        $month = Quote::where('created_at', '>=', now()->startOfMonth());
        $made = (clone $month)->count();
        $won = (clone $month)->where('status', 'convertido')->count();

        return view('quotes.index', [
            'quotes' => $query->latest('id')->paginate(20)->withQueryString(),
            'filter' => $filter,
            'counts' => [
                'abertos' => Quote::open()->whereDate('valid_until', '>=', $today)->count(),
                'vencidos' => Quote::open()->whereDate('valid_until', '<', $today)->count(),
            ],
            'month' => ['made' => $made, 'won' => $won, 'rate' => $made ? round($won / $made * 100) : 0, 'value' => (float) (clone $month)->where('status', 'convertido')->sum('total')],
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form(new Quote(['valid_until' => today()->addDays(7), 'customer_id' => $request->integer('customer_id') ?: null]));
    }

    public function store(QuoteRequest $request): RedirectResponse
    {
        $quote = $this->quotes->save($request->validated());
        AuditService::log('orcamento', "Orçamento {$quote->code} criado", $quote);

        return redirect()->route('quotes.show', $quote)->with('success', "Orçamento {$quote->code} salvo. Agora é só mandar para o cliente.");
    }

    public function show(Quote $quote): View
    {
        $quote->load(['items.product', 'customer', 'user', 'sale']);

        return view('quotes.show', ['quote' => $quote, 'message' => $this->quotes->message($quote)]);
    }

    public function edit(Quote $quote): View|RedirectResponse
    {
        if (! $quote->isOpen()) {
            return redirect()->route('quotes.show', $quote)->with('error', 'Só dá para editar orçamento aberto.');
        }

        return $this->form($quote->load('items'));
    }

    public function update(QuoteRequest $request, Quote $quote): RedirectResponse
    {
        abort_unless($quote->isOpen(), 403, 'Só dá para editar orçamento aberto.');
        $this->quotes->save($request->validated(), $quote);

        return redirect()->route('quotes.show', $quote)->with('success', 'Orçamento atualizado.');
    }

    public function destroy(Quote $quote): RedirectResponse
    {
        abort_if($quote->status === 'convertido', 403, 'Este orçamento já virou venda.');
        AuditService::log('orcamento', "Orçamento {$quote->code} excluído", $quote);
        $quote->delete();

        return redirect()->route('quotes.index')->with('success', 'Orçamento excluído.');
    }

    /** Abre o WhatsApp com o orçamento escrito. */
    public function whatsapp(Quote $quote, WhatsAppService $whatsapp): RedirectResponse
    {
        $phone = $whatsapp->normalizePhone($quote->phone());
        $message = $this->quotes->message($quote);
        $quote->update(['sent_at' => now()]);

        return redirect()->away($phone ? $whatsapp->link($phone, $message) : 'https://wa.me/?text='.rawurlencode($message));
    }

    public function refuse(Quote $quote): RedirectResponse
    {
        abort_unless($quote->isOpen(), 403);
        $quote->update(['status' => 'recusado']);

        return back()->with('success', 'Orçamento marcado como recusado.');
    }

    public function reopen(Quote $quote): RedirectResponse
    {
        abort_unless($quote->status === 'recusado' || $quote->isExpired(), 403);
        $quote->update(['status' => 'aberto', 'valid_until' => $quote->valid_until->lt(today()) ? today()->addDays(7) : $quote->valid_until]);

        return back()->with('success', 'Orçamento reaberto.');
    }

    private function form(Quote $quote): View
    {
        $products = Product::sortVariants(Product::where('status', '!=', 'cancelado')->get())
            ->sortBy(fn (Product $p) => mb_strtolower($p->name), SORT_NATURAL)->values()
            ->map(fn (Product $p) => ['id' => $p->id, 'name' => $p->fullName(), 'price' => (float) $p->sale_price, 'stock' => (int) $p->quantity]);

        return view('quotes.form', [
            'quote' => $quote,
            'customers' => Customer::orderBy('name')->get(['id', 'name', 'whatsapp', 'phone']),
            'products' => $products,
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Enums\TransactionType;
use App\Models\FinancialTransaction;
use App\Models\Installment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Services\FinanceService;
use App\Services\SellerPerformanceService;
use App\Support\Period;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, FinanceService $finance, SellerPerformanceService $performance): View
    {
        $period = Period::fromRequest($request);
        $previous = $period->comparable();

        $summary = $finance->summary($period);
        $before = $finance->summary($previous);

        $sold = SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', 'concluida')
            ->whereBetween('sales.sale_date', [$period->startDate(), $period->endDate()])
            ->select('sale_items.product_id', 'sale_items.description', DB::raw('SUM(sale_items.quantity) as qty'), DB::raw('SUM(sale_items.total) as revenue'))
            ->groupBy('sale_items.product_id', 'sale_items.description')
            ->orderByDesc('qty')
            ->limit(6)
            ->get();

        $products = Product::with('category')->whereIn('id', $sold->pluck('product_id')->filter())->get()->keyBy('id');

        $completed = Sale::completed()->whereBetween('sale_date', [$period->startDate(), $period->endDate()]);
        $methods = (clone $completed)
            ->selectRaw('payment_method, COUNT(*) as n, SUM(total) as total')
            ->groupBy('payment_method')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => (object) [
                'label' => $row->payment_method?->label() ?? 'Outro',
                'count' => (int) $row->n,
                'total' => (float) $row->total,
            ]);

        $today = Carbon::today();
        $todaySales = Sale::completed()->whereDate('sale_date', $today);

        $user = $request->user();

        return view('dashboard', [
            'hidden' => $user->dashboard_hidden ?? [],
            'blocks' => self::BLOCKS,
            'headline' => $this->headline($summary, $before, $previous, $period),
            'attention' => $this->attention($user),
            'latestNews' => \App\Models\Announcement::unseenFor($request->user())->first(),
            'period' => $period,
            'compare' => $previous,
            'summary' => $summary,
            'changes' => [
                'revenue' => $finance->compare($summary['revenue'], $before['revenue']),
                'received' => $finance->compare($summary['received'], $before['received']),
                'spent' => $finance->compare($summary['spent'], $before['spent']),
                'profit' => $finance->compare($summary['profit'], $before['profit']),
            ],
            'topExpenses' => $finance->topExpenses($period),
            'tasks' => app(\App\Services\TodayService::class)->tasks($request->user()),
            'pace' => round(Carbon::today()->day / Carbon::today()->daysInMonth * 100, 1),
            'recentSales' => Sale::with('customer')->withSum('items as units', 'quantity')->latest('sale_date')->latest('id')->limit(6)->get(),
            'overdue' => Installment::with(['customer', 'sale'])->open()->where('due_date', '<', $today->toDateString())->orderBy('due_date')->limit(6)->get(),
            'overdueCount' => Installment::open()->where('due_date', '<', $today->toDateString())->count(),
            'overdueTotal' => (float) Installment::open()->where('due_date', '<', $today->toDateString())->sum('amount'),
            'upcoming' => Installment::with(['customer', 'sale'])->open()->where('due_date', '>=', $today->toDateString())->orderBy('due_date')->limit(6)->get(),
            'methods' => $methods,
            'series' => $this->withPrevious($this->series($period), $this->series($previous)),
            'today' => ['total' => (float) (clone $todaySales)->sum('total'), 'count' => (clone $todaySales)->count()],
            'transactions' => FinancialTransaction::latest('date')->latest('id')->limit(6)->get(),
            'sold' => $sold->map(fn ($row) => (object) [
                'product' => $products->get($row->product_id),
                'description' => $row->description,
                'qty' => (int) $row->qty,
                'revenue' => (float) $row->revenue,
            ]),
            'entrada' => TransactionType::Entrada,
            'companyGoal' => $request->user()->isAdmin() ? $performance->companyGoal() : null,
            'myGoal' => $performance->userGoal($request->user()),
        ]);
    }

    /** Quadros do painel que cada pessoa pode esconder. */
    public const BLOCKS = [
        'resumo' => 'Resumo do período em uma frase',
        'hoje' => 'Hoje na sua loja',
        'atencao' => 'Precisa de atenção',
        'cobrancas' => 'Cobranças',
        'vendidos' => 'Mais vendidos',
        'pagamentos' => 'Formas de pagamento',
        'recentes' => 'Vendas recentes',
        'movimentacoes' => 'Movimentações',
    ];

    /** Salva os quadros que a pessoa quer ver no painel. */
    public function customize(Request $request): \Illuminate\Http\RedirectResponse
    {
        $shown = array_intersect(array_keys(self::BLOCKS), (array) $request->input('blocks', []));
        $request->user()->forceFill(['dashboard_hidden' => array_values(array_diff(array_keys(self::BLOCKS), $shown))])->save();

        return redirect()->route('dashboard')->with('success', 'Painel atualizado.');
    }

    /**
     * Uma frase em português dizendo se a loja cresceu ou caiu em relação ao período anterior.
     * Retorna null quando não há venda em nenhum dos dois períodos.
     */
    private function headline(array $now, array $before, Period $previous, Period $period): ?array
    {
        if ($now['revenue'] <= 0 && $before['revenue'] <= 0) {
            return null;
        }

        $pct = fn ($a, $b) => $b != 0 ? ($a - $b) / abs($b) * 100 : null;
        $fmt = fn ($v) => ($v >= 0 ? '+' : '−').number_format(abs($v), 0, ',', '.').'%';
        $revenue = $pct($now['revenue'], $before['revenue']);
        $profit = $pct($now['profit'], $before['profit']);
        $label = $previous->shortLabel();

        if ($revenue === null) {
            $title = 'Primeiras vendas registradas: nada para comparar com '.$label.'.';
            $tone = 'info';
        } else {
            $up = $revenue >= 0;
            $profitUp = $profit === null || $profit >= 0;
            $lead = match (true) {
                $up && $profitUp => 'A loja está crescendo: ',
                $up => 'A loja vendeu mais, mas lucrou menos: ',
                $profitUp => 'A loja vendeu menos, mas lucrou mais: ',
                default => 'A loja vendeu e lucrou menos: ',
            };
            $title = $lead.$fmt($revenue).' de faturamento'.($profit !== null ? ' e '.$fmt($profit).' de lucro' : '').' em relação a '.$label.'.';
            $tone = $up && $profitUp ? 'success' : ($up || $profitUp ? 'warning' : 'danger');
        }

        $details = [];
        $ticketNow = $now['sales_count'] > 0 ? $now['revenue'] / $now['sales_count'] : null;
        $ticketBefore = $before['sales_count'] > 0 ? $before['revenue'] / $before['sales_count'] : null;
        if ($ticketNow !== null && $ticketBefore !== null && abs($ticketNow - $ticketBefore) >= 0.5) {
            $details[] = 'Ticket médio '.($ticketNow > $ticketBefore ? 'subiu' : 'caiu').' de '.money($ticketBefore).' para '.money($ticketNow).'.';
        }
        $discount = fn (Period $p) => Sale::completed()->whereBetween('sale_date', [$p->startDate(), $p->endDate()])
            ->selectRaw('COALESCE(SUM(discount),0) as d, COALESCE(SUM(subtotal),0) as s')->first();
        $dNow = $discount($period);
        $dBefore = $discount($previous);
        $rateNow = $dNow->s > 0 ? $dNow->d / $dNow->s * 100 : 0;
        $rateBefore = $dBefore->s > 0 ? $dBefore->d / $dBefore->s * 100 : 0;
        if (abs($rateNow - $rateBefore) >= 1) {
            $details[] = 'Descontos '.($rateNow > $rateBefore ? 'subiram' : 'caíram').' de '.number_format($rateBefore, 0, ',', '.').'% para '.number_format($rateNow, 0, ',', '.').'% das vendas.';
        }

        return ['title' => $title, 'details' => implode(' ', $details), 'tone' => $tone];
    }

    /** Lista curta do que precisa de atenção agora, com link para resolver cada item. */
    private function attention(\App\Models\User $user): array
    {
        $today = Carbon::today()->toDateString();
        $items = [];

        $late = Installment::open()->where('due_date', '<', $today);
        if (($n = (clone $late)->count()) > 0) {
            $items[] = ['icon' => 'alert', 'title' => 'Parcelas atrasadas', 'value' => $n.' · '.money((float) $late->sum('amount')), 'tone' => 'danger', 'url' => route('dashboard').'#cobrancas'];
        }
        if (($n = Product::lowStock()->count()) > 0) {
            $items[] = ['icon' => 'box', 'title' => 'Estoque baixo', 'value' => $n.' '.($n === 1 ? 'produto' : 'produtos'), 'tone' => 'warning', 'url' => route('products.index', ['repor' => 1])];
        }
        if (($n = Product::stale(60)->count()) > 0) {
            $items[] = ['icon' => 'clock', 'title' => 'Parados há 60 dias ou mais', 'value' => $n.' '.($n === 1 ? 'produto' : 'produtos'), 'tone' => 'info', 'url' => route('products.index', ['parados' => 60])];
        }
        if (($n = \App\Models\CatalogOrder::pending()->count()) > 0) {
            $items[] = ['icon' => 'bag', 'title' => 'Pedidos online esperando', 'value' => (string) $n, 'tone' => 'warning', 'url' => route('orders.index')];
        }
        $expired = \App\Models\Quote::open()->whereDate('valid_until', '<', $today);
        if (($n = $expired->count()) > 0) {
            $items[] = ['icon' => 'note', 'title' => 'Orçamentos vencidos', 'value' => (string) $n, 'tone' => 'info', 'url' => route('quotes.index')];
        }

        return $items;
    }

    /** Junta a cada ponto o faturamento do mesmo dia (ou mês) do período anterior. */
    private function withPrevious(array $current, array $previous): array
    {
        foreach ($current as $i => $point) {
            $current[$i]['previous'] = isset($previous[$i]) ? $previous[$i]['revenue'] : null;
            $current[$i]['previous_title'] = $previous[$i]['title'] ?? null;
        }

        return $current;
    }

    /**
     * Faturamento e lucro do período para o gráfico: por dia até 62 dias, por mês acima disso.
     * Dias sem venda entram com zero para o gráfico não pular datas.
     */
    private function series(Period $period): array
    {
        $rows = Sale::completed()
            ->whereBetween('sale_date', [$period->startDate(), $period->endDate()])
            ->selectRaw('sale_date as day, SUM(total) as revenue, SUM(profit) as profit, COUNT(*) as n')
            ->groupBy('sale_date')
            ->get()
            ->keyBy(fn ($row) => Carbon::parse($row->day)->toDateString());

        $start = $period->start->copy()->startOfDay();
        $end = $period->end->copy()->startOfDay()->min(Carbon::today()->max($start));
        $monthly = $start->diffInDays($end) > 62;
        $buckets = [];

        for ($cursor = $start->copy(); $cursor->lte($end); $cursor->addDay()) {
            $key = $monthly ? $cursor->format('Y-m') : $cursor->toDateString();
            $buckets[$key] ??= [
                'url' => route('sales.index', ['periodo' => 'personalizado',
                    'inicio' => $monthly ? $cursor->copy()->startOfMonth()->max($start)->toDateString() : $key,
                    'fim' => $monthly ? $cursor->copy()->endOfMonth()->min($end)->toDateString() : $key]),
                'label' => $monthly ? ucfirst($cursor->translatedFormat('M')) : $cursor->format('d/m'),
                'title' => $monthly ? ucfirst($cursor->translatedFormat('F \\d\\e Y')) : ucfirst($cursor->translatedFormat('D, d/m')),
                'revenue' => 0.0, 'profit' => 0.0, 'count' => 0,
            ];
            if ($row = $rows->get($cursor->toDateString())) {
                $buckets[$key]['revenue'] += (float) $row->revenue;
                $buckets[$key]['profit'] += (float) $row->profit;
                $buckets[$key]['count'] += (int) $row->n;
            }
        }

        return array_values(array_map(fn ($b) => array_merge($b, ['revenue' => round($b['revenue'], 2), 'profit' => round($b['profit'], 2)]), $buckets));
    }

    /** Marca (ou desmarca) um item do "Hoje" como feito. */
    public function check(Request $request, \App\Services\TodayService $today): \Symfony\Component\HttpFoundation\Response
    {
        $data = $request->validate(['key' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/'], 'done' => ['required', 'boolean']]);
        $today->toggle($data['key'], (bool) $data['done'], $request->user());

        return $request->expectsJson() ? response()->json(['ok' => true]) : back();
    }
}

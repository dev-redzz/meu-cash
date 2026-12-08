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

        return view('dashboard', [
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

    /** Fechamento do dia no WhatsApp da loja (telefone de Configurações › Empresa). */
    public function summary(\App\Services\DailySummaryService $daily): \Illuminate\Http\RedirectResponse
    {
        $link = $daily->whatsappLink($daily->build());

        return $link
            ? redirect()->away($link)
            : redirect()->route('settings.edit')->with('error', 'Cadastre o WhatsApp da loja (campo Telefone) para receber o resumo do dia.');
    }
}

<?php

namespace App\Services;

use App\Enums\TransactionType;
use App\Models\FinancialTransaction;
use App\Models\Installment;
use App\Models\Payment;
use App\Models\Sale;
use App\Support\CardFees;
use App\Support\Period;
use Illuminate\Support\Carbon;

/** Números do financeiro que vão além do fluxo de caixa: taxas, lucro líquido, caixa futuro e atrasos. */
class FinanceInsightService
{
    public function __construct(private readonly FinanceService $finance)
    {
    }

    /** Taxas da maquininha sobre o que entrou em débito e crédito no período. */
    public function cardFees(Period $period): array
    {
        $rows = Payment::query()->leftJoin('sales', 'sales.id', '=', 'payments.sale_id')
            ->whereBetween('payments.paid_at', [$period->startDate(), $period->endDate()])
            ->whereIn('payments.payment_method', ['debito', 'credito'])
            ->get(['payments.amount', 'payments.payment_method', 'sales.card_installments']);

        $gross = 0.0;
        $fees = 0.0;
        $byMethod = ['debito' => 0.0, 'credito' => 0.0];
        foreach ($rows as $row) {
            $method = $row->payment_method instanceof \BackedEnum ? $row->payment_method->value : $row->payment_method;
            $fee = (float) $row->amount * CardFees::rate($method, (int) ($row->card_installments ?: 1)) / 100;
            $gross += (float) $row->amount;
            $fees += $fee;
            $byMethod[$method] += $fee;
        }

        return ['gross' => round($gross, 2), 'fees' => round($fees, 2), 'net' => round($gross - $fees, 2), 'byMethod' => array_map(fn ($v) => round($v, 2), $byMethod)];
    }

    /** Lucro das vendas menos taxas do cartão, comissões e despesas da loja (sem contar compra de estoque nem retiradas). */
    public function netProfit(Period $period, ?array $fees = null): array
    {
        $sales = Sale::completed()->whereBetween('sale_date', [$period->startDate(), $period->endDate()]);
        $gross = round((float) (clone $sales)->sum('profit'), 2);
        $commissions = round((float) (clone $sales)->sum('commission'), 2);
        $fees ??= $this->cardFees($period);
        $expenses = round((float) FinancialTransaction::between($period->start, $period->end)
            ->where('type', TransactionType::Saida->value)
            ->where(fn ($q) => $q->whereIn('origin', ['conta_pagar', 'despesa_servico'])
                ->orWhere(fn ($m) => $m->where('origin', 'manual')->whereIn('category', ['despesa', 'outros_pagamentos'])))
            ->sum('amount'), 2);

        return [
            'gross' => $gross,
            'fees' => $fees['fees'],
            'commissions' => $commissions,
            'expenses' => $expenses,
            'net' => round($gross - $fees['fees'] - $commissions - $expenses, 2),
        ];
    }

    /**
     * Caixa dos próximos dias: saldo de hoje + parcelas que vencem − a média de saídas por dia dos últimos 60 dias
     * (sem retiradas do dono). Mostra o dia em que o caixa fica mais baixo.
     */
    public function forecast(int $days = 30): array
    {
        $today = Carbon::today();
        $balance = $this->finance->balance();
        $outLast = (float) FinancialTransaction::between($today->copy()->subDays(60), $today->copy()->subDay()->endOfDay())
            ->where('type', TransactionType::Saida->value)->where(fn ($q) => $q->whereNull('category')->orWhere('category', '!=', 'retirada'))->sum('amount');
        $outPerDay = round($outLast / 60, 2);
        $due = Installment::open()->whereBetween('due_date', [$today->toDateString(), $today->copy()->addDays($days - 1)->toDateString()])
            ->selectRaw('due_date, SUM(amount) as total')->groupBy('due_date')->pluck('total', 'due_date')
            ->mapWithKeys(fn ($v, $k) => [Carbon::parse($k)->toDateString() => (float) $v]);

        $points = [];
        $running = $balance;
        for ($i = 0; $i < $days; $i++) {
            $day = $today->copy()->addDays($i);
            $in = $due[$day->toDateString()] ?? 0.0;
            $running = round($running + $in - $outPerDay, 2);
            $points[] = ['date' => $day->format('d/m'), 'in' => $in, 'out' => $outPerDay, 'balance' => $running];
        }
        $low = collect($points)->sortBy('balance')->first();

        return ['start' => $balance, 'points' => $points, 'outPerDay' => $outPerDay, 'in' => round($due->sum(), 2), 'low' => $low, 'end' => $running];
    }

    /** Atraso detalhado: total, quantas parcelas, média de dias e concentração nos maiores devedores. */
    public function overdue(): array
    {
        // Somas e contagens no banco: com muitas parcelas atrasadas, carregar uma por uma deixava a tela lenta.
        $today = Carbon::today();
        $base = Installment::open()->where('due_date', '<', $today->toDateString());
        $groups = (clone $base)->selectRaw('customer_id, SUM(amount) as total, COUNT(*) as n')->groupBy('customer_id')->get();
        $count = (int) $groups->sum('n');
        $total = round((float) $groups->sum('total'), 2);
        $diff = \Illuminate\Support\Facades\DB::getDriverName() === 'sqlite' ? 'julianday(?) - julianday(due_date)' : 'DATEDIFF(?, due_date)';
        $days = $count ? (float) (clone $base)->selectRaw("AVG({$diff}) as d", [$today->toDateString()])->value('d') : 0;
        $names = \App\Models\Customer::whereIn('id', $groups->sortByDesc('total')->take(3)->pluck('customer_id')->filter())->pluck('name', 'id');
        $byCustomer = $groups->map(fn ($g) => ['name' => $names[$g->customer_id] ?? 'Sem cliente', 'total' => round((float) $g->total, 2), 'count' => (int) $g->n])
            ->sortByDesc('total')->values();
        $top = $byCustomer->take(3);

        return [
            'total' => $total,
            'count' => $count,
            'avgDays' => (int) round($days),
            'customers' => $byCustomer->count(),
            'top' => $top,
            'topShare' => $total > 0 ? (int) round($top->sum('total') / $total * 100) : 0,
        ];
    }
}

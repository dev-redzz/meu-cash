<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Models\Installment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Fiado a receber: todas as parcelas em aberto da loja, por ordem de vencimento. */
class ReceivableController extends Controller
{
    public const FILTERS = [
        'todas' => 'Todas',
        'vencidas' => 'Vencidas',
        'hoje' => 'Vence hoje',
        'semana' => 'Próximos 7 dias',
    ];

    public function index(Request $request): View
    {
        $filter = array_key_exists((string) $request->query('ver'), self::FILTERS) ? (string) $request->query('ver') : 'todas';
        $today = today();

        $scopes = [
            'todas' => fn (Builder $q) => $q,
            'vencidas' => fn (Builder $q) => $q->whereDate('due_date', '<', $today),
            'hoje' => fn (Builder $q) => $q->whereDate('due_date', $today),
            'semana' => fn (Builder $q) => $q->whereDate('due_date', '>', $today)->whereDate('due_date', '<=', $today->copy()->addDays(7)),
        ];

        $open = fn () => Installment::open();
        $sum = fn (string $key) => (object) [
            'total' => (float) $scopes[$key]($open())->sum('amount'),
            'count' => $scopes[$key]($open())->count(),
        ];
        $totals = collect(array_keys(self::FILTERS))->mapWithKeys(fn ($k) => [$k => $sum($k)]);

        $term = trim((string) $request->query('q'));
        $installments = $scopes[$filter]($open())
            ->with(['customer', 'sale'])
            ->when($term !== '', fn ($q) => $q->whereHas('customer', fn ($c) => $c->where('name', 'like', '%'.$term.'%')))
            ->orderBy('due_date')->orderBy('id')
            ->paginate(30)->withQueryString();

        $debtors = Installment::open()->whereNotNull('customer_id')
            ->selectRaw('customer_id, sum(amount) as total, count(*) as parcels, min(due_date) as oldest')
            ->groupBy('customer_id')->orderByDesc('total')->limit(5)
            ->with('customer:id,name')->get();

        return view('receivables.index', [
            'filter' => $filter,
            'totals' => $totals,
            'installments' => $installments,
            'debtors' => $debtors,
            'receivingMethods' => PaymentMethod::receiving(),
        ]);
    }
}

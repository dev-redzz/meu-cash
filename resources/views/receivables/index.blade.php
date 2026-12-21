@extends('layouts.app')

@section('title', 'Fiado a receber')

@section('subtitle', 'Todas as parcelas em aberto da loja, da mais antiga para a mais nova.')

@section('content')
<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3"><x-stat label="Total a receber" icon="wallet" accent="blue" :value="money($totals['todas']->total)" :hint="$totals['todas']->count.' '.($totals['todas']->count === 1 ? 'parcela' : 'parcelas')" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Vencidas" icon="alert" accent="rose" :value="money($totals['vencidas']->total)" :hint="$totals['vencidas']->count.' '.($totals['vencidas']->count === 1 ? 'parcela' : 'parcelas')" :tone="$totals['vencidas']->total > 0 ? 'negative' : null" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Vence hoje" icon="clock" accent="amber" :value="money($totals['hoje']->total)" :hint="$totals['hoje']->count.' '.($totals['hoje']->count === 1 ? 'parcela' : 'parcelas')" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Próximos 7 dias" icon="calendar" accent="green" :value="money($totals['semana']->total)" :hint="$totals['semana']->count.' '.($totals['semana']->count === 1 ? 'parcela' : 'parcelas')" /></div>
</div>

<div class="row g-3">
    <div class="col-xxl-9">
        <div class="panel">
            <div class="panel-header flex-wrap gap-2">
                <nav class="status-chips" aria-label="Quais parcelas mostrar">
                    @foreach (\App\Http\Controllers\ReceivableController::FILTERS as $key => $label)
                        <a href="{{ route('receivables.index', array_filter(['ver' => $key === 'todas' ? null : $key, 'q' => request('q')])) }}" @class(['status-chip', 'active' => $filter === $key]) @if ($filter === $key) aria-current="page" @endif>
                            {{ $label }} <span>{{ $totals[$key]->count }}</span>
                        </a>
                    @endforeach
                </nav>
                <form method="GET" class="ms-auto" role="search">
                    @if ($filter !== 'todas')<input type="hidden" name="ver" value="{{ $filter }}">@endif
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Buscar cliente" aria-label="Buscar cliente">
                </form>
            </div>
            @include('partials.installments-table', ['installments' => $installments, 'showCustomer' => true, 'showOrigin' => true, 'showPaid' => false])
            @if ($installments->hasPages())
                <div class="panel-body pt-0">{{ $installments->links() }}</div>
            @endif
        </div>
    </div>
    <div class="col-xxl-3">
        <section class="panel">
            <div class="panel-header"><h2 class="panel-title">Quem mais deve</h2></div>
            <ul class="list-unstyled mb-0 debtor-list">
                @forelse ($debtors as $row)
                    <li>
                        <div class="min-w-0 flex-grow-1">
                            <a href="{{ route('customers.show', $row->customer_id) }}" class="fw-semibold text-truncate d-block">{{ $row->customer?->name ?? 'Cliente' }}</a>
                            <span class="small text-muted-2">{{ $row->parcels }} {{ $row->parcels == 1 ? 'parcela' : 'parcelas' }} · desde {{ \Illuminate\Support\Carbon::parse($row->oldest)->format('d/m') }}</span>
                        </div>
                        <b class="text-nowrap">{{ money($row->total) }}</b>
                    </li>
                @empty
                    <li class="text-muted-2 small">Ninguém devendo. 🎉</li>
                @endforelse
            </ul>
        </section>
    </div>
</div>

@include('partials.pay-modal', ['receivingMethods' => $receivingMethods])
@include('partials.due-modal')
@endsection

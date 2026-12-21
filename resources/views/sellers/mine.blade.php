@extends('layouts.app')

@section('title', 'Minhas vendas')

@section('actions')
    <x-period :period="$period" />
    <a href="{{ route('sales.create') }}" class="btn btn-cta"><span class="btn-cta-icon"><x-icon name="plus" width="16" height="16" /></span>Nova venda</a>
@endsection

@section('content')
<section class="mine-hero mb-3">
    <div class="mine-hero-grid">
        <div><span>Vendi</span><strong>{{ money($me?->revenue ?? 0) }}</strong><small>{{ $me?->sales ?? 0 }} {{ ($me?->sales ?? 0) === 1 ? 'venda' : 'vendas' }} no período</small></div>
        <div><span>Minha comissão</span><strong>{{ money($me?->commission ?? 0) }}</strong><small>{{ (float) auth()->user()->commission_rate > 0 ? number_format((float) auth()->user()->commission_rate, 2, ',', '.').'% nas vendas' : 'Sem comissão definida' }}</small></div>
        <div>
            <span>Falta para a meta</span>
            @if ($goal)
                <strong>{{ $goal->missing > 0 ? money($goal->missing) : 'Meta batida' }}</strong>
                <small>{{ $goal->missing > 0 ? money($goal->per_day).' por dia em '.$goal->days_left.' dias' : 'Tudo o que vender agora é extra' }}</small>
            @else
                <strong>—</strong><small>Sem meta definida</small>
            @endif
        </div>
        <div><span>No ranking</span><strong>{{ $position ? $position.'º' : '—' }}</strong><small>de {{ $teamSize }} {{ $teamSize === 1 ? 'pessoa' : 'pessoas' }}</small></div>
    </div>
    @if ($goal)
        <div class="mine-hero-bar" role="img" aria-label="Meta do mês: {{ number_format($goal->progress, 0, ',', '.') }}%"><span style="width: {{ min(100, $goal->progress) }}%"></span></div>
        <div class="mine-hero-note">{{ number_format($goal->progress, 0, ',', '.') }}% da meta de {{ money($goal->goal) }} no mês</div>
    @endif
</section>

<div class="row g-3">
    <div class="col-lg-4">
        <section class="panel">
            <div class="panel-header"><h2 class="panel-title">Como estou vendendo</h2></div>
            <div class="list-row"><span>Ticket médio</span><span class="num fw-semibold">{{ money($me?->ticket ?? 0) }}</span></div>
            <div class="list-row"><span>Desconto médio</span><span class="num">{{ number_format($me?->discount_pct ?? 0, 1, ',', '.') }}%</span></div>
            <div class="list-row"><span>Itens por venda</span><span class="num">{{ number_format($me?->items_per_sale ?? 0, 1, ',', '.') }}</span></div>
            <div class="list-row"><span>Lucro que trouxe</span><span class="num text-positive">{{ money($me?->profit ?? 0) }}</span></div>
        </section>
    </div>
    <div class="col-lg-8">
        <section class="panel">
            <div class="panel-header"><h2 class="panel-title">Minhas vendas no período</h2></div>
            @forelse ($sales as $sale)
                <a href="{{ route('sales.show', $sale) }}" class="dash2-line is-link">
                    <span class="dash2-avatar">{{ mb_strtoupper(mb_substr($sale->customerName(), 0, 1)) }}</span>
                    <span class="min-w-0 flex-grow-1">
                        <span class="dash2-line-title">{{ $sale->customerName() }}</span>
                        <span class="dash2-line-sub">{{ $sale->code }} · {{ $sale->sale_date->format('d/m/Y') }}</span>
                    </span>
                    @if ($sale->status->value !== 'concluida')<x-status :value="$sale->status" />@endif
                    <span class="text-end">
                        <span class="dash2-line-value d-block">{{ money($sale->total) }}</span>
                        @if ((float) $sale->commission > 0)<span class="small text-positive">comissão {{ money($sale->commission) }}</span>@endif
                    </span>
                </a>
            @empty
                <x-empty icon="cart" message="Nenhuma venda sua neste período." />
            @endforelse
        </section>
    </div>
</div>
@endsection

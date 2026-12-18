@extends('layouts.app')

@section('title', 'Orçamentos')

@section('actions')
    <a href="{{ route('quotes.create') }}" class="btn btn-cta"><span class="btn-cta-icon"><x-icon name="plus" width="16" height="16" /></span>Novo orçamento</a>
@endsection

@php $pill = ['aberto' => 'info', 'vencido' => 'warning', 'convertido' => 'success', 'recusado' => 'secondary']; @endphp

@section('content')
<div class="quote-month mb-3">
    <div><strong>{{ $month['made'] }}</strong><span>orçamentos no mês</span></div>
    <div><strong>{{ $month['won'] }}</strong><span>viraram venda</span></div>
    <div><strong>{{ $month['rate'] }}%</strong><span>de conversão</span></div>
    <div><strong>{{ money($month['value']) }}</strong><span>vendidos por orçamento</span></div>
</div>

<div class="panel">
    <div class="panel-header flex-wrap gap-2">
        <nav class="status-chips" aria-label="Situação dos orçamentos">
            @foreach (\App\Http\Controllers\QuoteController::FILTERS as $key => $label)
                <a href="{{ route('quotes.index', $key === 'abertos' ? [] : ['status' => $key]) }}" @class(['status-chip', 'active' => $filter === $key]) @if ($filter === $key) aria-current="page" @endif>
                    {{ $label }}@isset($counts[$key]) <span>{{ $counts[$key] }}</span>@endisset
                </a>
            @endforeach
        </nav>
        <form method="GET" class="ms-auto" role="search">
            @if ($filter !== 'abertos')<input type="hidden" name="status" value="{{ $filter }}">@endif
            <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Buscar cliente ou código" aria-label="Buscar orçamento">
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th data-stack-title>Código</th>
                    <th>Cliente</th>
                    <th>Validade</th>
                    <th>Situação</th>
                    <th class="num">Total</th>
                    <th><span class="visually-hidden">Ações</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($quotes as $quote)
                    <tr>
                        <td><a href="{{ route('quotes.show', $quote) }}" class="fw-semibold">{{ $quote->code }}</a></td>
                        <td>{{ $quote->name() }}</td>
                        <td>{{ $quote->valid_until->format('d/m/Y') }}</td>
                        <td><span class="pill pill-{{ $pill[$quote->state()] }}">{{ $quote->stateLabel() }}</span>@if ($quote->sent_at && $quote->isOpen()) <span class="small text-muted-2">· enviado</span>@endif</td>
                        <td class="num">{{ money($quote->total) }}</td>
                        <td class="text-end"><a href="{{ route('quotes.show', $quote) }}" class="icon-btn" title="Ver orçamento"><x-icon name="eye" width="16" height="16" /></a></td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty :message="$filter === 'abertos' ? 'Nenhum orçamento aberto. O cliente pediu preço? Monte um orçamento e mande no WhatsApp.' : 'Nada por aqui.'" /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($quotes->hasPages())<div class="panel-body pt-0">{{ $quotes->links() }}</div>@endif
</div>
@endsection

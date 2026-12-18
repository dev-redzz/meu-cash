@extends('layouts.app')

@section('title', 'Orçamento '.$quote->code)

@php $pill = ['aberto' => 'info', 'vencido' => 'warning', 'convertido' => 'success', 'recusado' => 'secondary']; @endphp

@section('actions')
    @if ($quote->isOpen() && ! $quote->isExpired())
        <a href="{{ route('quotes.whatsapp', $quote) }}" target="_blank" rel="noopener" class="btn btn-cta btn-cta-light"><span class="btn-cta-icon"><x-icon name="whatsapp" width="16" height="16" /></span>{{ $quote->sent_at ? 'Mandar de novo' : 'Enviar no WhatsApp' }}</a>
        <a href="{{ route('sales.create', ['orcamento' => $quote->id]) }}" class="btn btn-cta"><span class="btn-cta-icon"><x-icon name="cart" width="16" height="16" /></span>Virar venda</a>
    @elseif ($quote->sale)
        <a href="{{ route('sales.show', $quote->sale) }}" class="btn btn-cta btn-cta-light"><span class="btn-cta-icon"><x-icon name="eye" width="16" height="16" /></span>Ver venda {{ $quote->sale->code }}</a>
    @endif
@endsection

@section('content')
<div class="row g-3">
    <div class="col-xl-8">
        <div class="panel">
            <div class="panel-header">
                <div>
                    <h2 class="panel-title">{{ $quote->name() }}</h2>
                    <p class="small text-muted-2 mb-0">{{ $quote->phone() ? phone_br($quote->phone()).' · ' : '' }}feito em {{ $quote->created_at->format('d/m/Y') }}{{ $quote->user ? ' por '.$quote->user->name : '' }}</p>
                </div>
                <span class="pill pill-{{ $pill[$quote->state()] }}">{{ $quote->stateLabel() }}</span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Produto</th><th class="num">Qtd.</th><th class="num">Preço</th><th class="num">Total</th></tr></thead>
                    <tbody>
                        @foreach ($quote->items as $item)
                            <tr>
                                <td>{{ $item->description }}@if ($item->product && $item->product->quantity < $item->quantity) <span class="pill pill-warning ms-1">{{ $item->product->quantity > 0 ? 'só '.$item->product->quantity.' em estoque' : 'sem estoque' }}</span>@endif</td>
                                <td class="num">{{ $item->quantity }}</td>
                                <td class="num">{{ money($item->unit_price) }}</td>
                                <td class="num">{{ money($item->total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        @if ($quote->discount > 0)<tr><td colspan="3" class="text-end">Desconto</td><td class="num">− {{ money($quote->discount) }}</td></tr>@endif
                        <tr><td colspan="3" class="text-end fw-bold">Total</td><td class="num fw-bold">{{ money($quote->total) }}</td></tr>
                    </tfoot>
                </table>
            </div>
            @if ($quote->notes)<div class="panel-body border-top small">{{ $quote->notes }}</div>@endif
        </div>
    </div>
    <div class="col-xl-4">
        <div class="panel mb-3">
            <div class="panel-body">
                <dl class="quote-facts mb-0">
                    <dt>Vale até</dt><dd @class(['text-negative' => $quote->isExpired()])>{{ $quote->valid_until->format('d/m/Y') }}{{ $quote->isExpired() ? ' (vencido)' : '' }}</dd>
                    <dt>Enviado</dt><dd>{{ $quote->sent_at ? $quote->sent_at->format('d/m/Y H:i') : 'Ainda não' }}</dd>
                </dl>
            </div>
        </div>
        <div class="panel">
            <div class="panel-header"><h2 class="panel-title">Mensagem do WhatsApp</h2></div>
            <div class="panel-body"><div class="quote-message">{{ $message }}</div></div>
        </div>
        <div class="d-flex flex-wrap gap-2 mt-3">
            @if ($quote->isOpen())
                <a href="{{ route('quotes.edit', $quote) }}" class="btn btn-light btn-sm">Editar</a>
                <form method="POST" action="{{ route('quotes.refuse', $quote) }}">@csrf<button class="btn btn-light btn-sm">Cliente recusou</button></form>
            @endif
            @if ($quote->status === 'recusado' || $quote->isExpired())
                <form method="POST" action="{{ route('quotes.reopen', $quote) }}">@csrf<button class="btn btn-light btn-sm">Reabrir</button></form>
            @endif
            @if ($quote->status !== 'convertido')
                <form method="POST" action="{{ route('quotes.destroy', $quote) }}" data-confirm="Excluir o orçamento {{ $quote->code }}?">@csrf @method('DELETE')<button class="btn btn-link btn-sm text-danger">Excluir</button></form>
            @endif
        </div>
    </div>
</div>
@endsection

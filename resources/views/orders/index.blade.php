@extends('layouts.app')

@section('title', 'Pedidos online')

@section('subtitle', 'Pedidos feitos pela sua loja online. Confirme para virar venda: o estoque baixa e o pedido entra no caixa.')

@section('content')
@php
    $tabs = ['pendente' => 'Esperando', 'confirmado' => 'Confirmados', 'recusado' => 'Recusados'];
@endphp
<nav class="status-chips mb-3" aria-label="Situação dos pedidos">
    @foreach ($tabs as $key => $label)
        <a href="{{ route('orders.index', $key === 'pendente' ? [] : ['status' => $key]) }}" @class(['status-chip', 'active' => $status === $key]) @if ($status === $key) aria-current="page" @endif>
            {{ $label }} <span>{{ $counts[$key] ?? 0 }}</span>
        </a>
    @endforeach
</nav>

@if ($orders->isEmpty())
    <div class="panel">
        <div class="empty-state">
            <span class="empty-state-icon"><x-icon name="bag" width="26" height="26" /></span>
            <h2 class="h6 mb-0 text-body">{{ $status === 'pendente' ? 'Nenhum pedido esperando' : 'Nada por aqui' }}</h2>
            <p class="text-muted-2 mb-0">
                @if ($status === 'pendente')
                    Quando um cliente enviar a sacola pela loja online, o pedido aparece aqui (e chega no seu WhatsApp).
                @else
                    Os pedidos {{ $status === 'confirmado' ? 'confirmados' : 'recusados' }} aparecem nesta lista.
                @endif
            </p>
        </div>
    </div>
@else
    <div class="orders-grid">
        @foreach ($orders as $order)
            <article class="order-card" aria-labelledby="order-{{ $order->id }}">
                <header class="order-head">
                    <div class="min-w-0">
                        <h2 class="order-title" id="order-{{ $order->id }}">Pedido de {{ $order->name() }}</h2>
                        <p class="order-meta">#{{ $order->ref }}, {{ $order->created_at->diffForHumans() }}@if ($order->customer_phone), <a href="https://wa.me/{{ strlen($order->customer_phone) <= 11 ? '55'.$order->customer_phone : $order->customer_phone }}" target="_blank" rel="noopener">{{ phone_br($order->customer_phone) }}</a>@endif</p>
                    </div>
                    @if ($order->isPending())
                        <span @class(['order-badge', 'is-new' => $order->created_at->gt(now()->subHours(2))])>{{ $order->created_at->gt(now()->subHours(2)) ? 'Novo' : 'Esperando' }}</span>
                    @elseif ($order->status === 'confirmado')
                        <span class="order-badge is-done">Virou venda</span>
                    @else
                        <span class="order-badge is-off">Recusado</span>
                    @endif
                </header>

                <ul class="order-items">
                    @foreach ($order->items as $item)
                        <li>
                            @if ($photos[$item['product_id']] ?? null)
                                <img src="{{ $photos[$item['product_id']] }}" alt="" width="44" height="52" loading="lazy">
                            @else
                                <span class="order-noimg" aria-hidden="true"><x-icon name="box" width="18" height="18" /></span>
                            @endif
                            <span class="order-item-name">{{ $item['name'] }}<small>{{ $item['qty'] }} × {{ money($item['price']) }}</small></span>
                            <strong>{{ money($item['total']) }}</strong>
                        </li>
                    @endforeach
                </ul>

                <dl class="order-info">
                    <div><dt>Receber</dt><dd>{{ $order->delivery === 'entrega' ? 'Entrega: '.$order->address : 'Retirada na loja' }}</dd></div>
                    @if ($order->payment)<div><dt>Pagamento</dt><dd>{{ $order->payment }}</dd></div>@endif
                    @if ($order->note)<div><dt>Observação</dt><dd>{{ $order->note }}</dd></div>@endif
                </dl>

                <footer class="order-foot">
                    <p class="order-total"><span>Total</span>{{ money($order->total) }}</p>
                    @if ($order->isPending())
                        <form method="POST" action="{{ route('orders.reject', $order) }}" data-confirm="Recusar o pedido de {{ $order->name() }}? Ele sai da lista de espera e nada muda no estoque.">
                            @csrf
                            <button class="btn btn-light">Recusar</button>
                        </form>
                        <form method="POST" action="{{ route('orders.confirm', $order) }}" class="order-confirm">
                            @csrf
                            <label class="visually-hidden" for="pay-{{ $order->id }}">Forma de pagamento</label>
                            <select name="payment_method" id="pay-{{ $order->id }}" class="form-select form-select-sm">
                                @foreach (\App\Services\CatalogOrderService::PAYMENTS as $label => $method)
                                    <option value="{{ $method }}" @selected($service->suggestedPayment($order) === $method)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-primary">Confirmar e virar venda</button>
                        </form>
                    @elseif ($order->sale)
                        <a href="{{ route('sales.show', $order->sale) }}" class="btn btn-light">Ver venda {{ $order->sale->code }}</a>
                    @endif
                </footer>
                @if (! $order->isPending() && $order->handler)
                    <p class="order-handled">{{ $order->status === 'confirmado' ? 'Confirmado' : 'Recusado' }} por {{ $order->handler->name }} em {{ $order->handled_at?->format('d/m H:i') }}</p>
                @endif
            </article>
        @endforeach
    </div>
    <div class="mt-3">{{ $orders->links() }}</div>
@endif
@endsection

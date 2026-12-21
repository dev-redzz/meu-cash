@extends('layouts.app')

@section('title', 'Venda '.$sale->code)

@section('actions')
    <a href="{{ route('receipts.show', $sale) }}" target="_blank" class="btn btn-cta"><span class="btn-cta-icon"><x-icon name="receipt" width="16" height="16" /></span>Comprovante</a>
    @if ($sale->customer?->whatsappNumber())
        <a href="{{ route('receipts.whatsapp', $sale) }}" target="_blank" rel="noopener" class="btn btn-cta btn-cta-green"><span class="btn-cta-icon"><x-icon name="whatsapp" width="16" height="16" /></span>Enviar comprovante</a>
    @endif
    @if (\App\Models\Setting::get('warranty_enabled', '0') === '1')
        <a href="{{ route('warranty.pdf', $sale) }}" target="_blank" class="btn btn-cta btn-cta-light"><span class="btn-cta-icon"><x-icon name="lock" width="16" height="16" /></span>Termo de garantia</a>
    @endif
    @if ($sale->status->value === 'concluida')
        <a href="{{ route('sales.exchange', $sale) }}" class="btn btn-cta btn-cta-light"><span class="btn-cta-icon"><x-icon name="refresh" width="16" height="16" /></span>Troca</a>
    @endif
    <a href="{{ route('sales.edit', $sale) }}" class="btn btn-cta btn-cta-light"><span class="btn-cta-icon"><x-icon name="pencil" width="16" height="16" /></span>Editar</a>
    @can('admin')
        {{-- Ações que desfazem a venda ficam guardadas em "Mais": longe do clique por engano e sem poluir o topo. --}}
        <div class="dropdown">
            <button type="button" class="btn btn-cta btn-cta-light" data-bs-toggle="dropdown" aria-expanded="false" data-bs-popper-config='{"strategy":"fixed"}'>
                <span class="btn-cta-icon"><x-icon name="more" width="16" height="16" /></span>Mais
            </button>
            <ul class="dropdown-menu dropdown-menu-end danger-menu">
                @if ($sale->status->value === 'concluida')
                    <li>
                        <form method="POST" action="{{ route('sales.cancel', $sale) }}" data-confirm="Cancelar esta venda? O estoque volta, as parcelas são canceladas e o dinheiro dela sai do caixa. A venda continua no histórico como cancelada.">
                            @csrf
                            <button class="dropdown-item"><x-icon name="alert" width="16" height="16" /><span><strong>Cancelar venda</strong><small>Fica no histórico como cancelada</small></span></button>
                        </form>
                    </li>
                @endif
                <li>
                    <form method="POST" action="{{ route('sales.destroy', $sale) }}" data-confirm="Excluir a venda {{ $sale->code }} de vez? O estoque volta, o dinheiro dela sai do caixa e ela some do sistema. Não dá para desfazer.">
                        @csrf @method('DELETE')
                        <button class="dropdown-item is-danger"><x-icon name="trash" width="16" height="16" /><span><strong>Excluir venda</strong><small>Apaga de vez, sem histórico</small></span></button>
                    </form>
                </li>
            </ul>
        </div>
    @endcan
    @cannot('admin')
        @if ($sale->status->value === 'concluida')
            <form method="POST" action="{{ route('sales.cancel.request', $sale) }}" data-confirm="Pedir ao dono para cancelar esta venda?">
                @csrf
                <button class="btn btn-cta btn-cta-light btn-cta-warn"><span class="btn-cta-icon"><x-icon name="alert" width="16" height="16" /></span>Pedir cancelamento</button>
            </form>
        @endif
    @endcannot
@endsection

@section('content')
@php $received = $sale->payments->sum('amount'); $open = $sale->installments->filter->isOpen()->sum('amount'); @endphp
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><x-stat label="Total da venda" icon="receipt" accent="blue" :value="money($sale->total)" :hint="$sale->discount > 0 ? 'Desconto de '.money($sale->discount) : null" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Recebido" icon="arrow-in" accent="green" :value="money($received)" tone="positive" /></div>
    <div class="col-6 col-lg-3"><x-stat label="A receber" icon="clock" accent="amber" :value="money($open)" :tone="$open > 0 ? 'warning' : null" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Lucro" icon="trend-up" accent="violet" :value="money($sale->profit)" :tone="$sale->profit >= 0 ? 'positive' : 'negative'" :hint="'Custo '.money($sale->cost_total)" /></div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="panel">
            <div class="panel-header"><h2 class="panel-title">Dados da venda</h2><x-status :value="$sale->status" /></div>
            <div class="panel-body small">
                <dl class="row mb-0">
                    <dt class="col-5 text-muted-2 fw-normal">Código</dt><dd class="col-7">{{ $sale->code }}</dd>
                    <dt class="col-5 text-muted-2 fw-normal">Data</dt><dd class="col-7">{{ $sale->sale_date->format('d/m/Y') }}</dd>
                    <dt class="col-5 text-muted-2 fw-normal">Cliente</dt>
                    <dd class="col-7">
                        @if ($sale->customer)<a href="{{ route('customers.show', $sale->customer) }}">{{ $sale->customer->name }}</a>@else Consumidor final @endif
                    </dd>
                    <dt class="col-5 text-muted-2 fw-normal">Pagamento</dt>
                    <dd class="col-7">
                        @if ($sale->payment_split)
                            @foreach ($sale->payment_split as $part)
                                <div>{{ \App\Enums\PaymentMethod::tryFrom($part['method'])?->label() ?? $part['method'] }} · {{ money($part['amount']) }}</div>
                            @endforeach
                        @else
                            {{ $sale->payment_method->label() }}
                        @endif
                        @if ($sale->card_installments > 1)<div class="text-muted-2">Cartão em {{ $sale->card_installments }}x</div>@endif
                    </dd>
                    <dt class="col-5 text-muted-2 fw-normal">Entrada</dt><dd class="col-7">{{ money($sale->down_payment) }}</dd>
                    <dt class="col-5 text-muted-2 fw-normal">Parcelas</dt><dd class="col-7">{{ $sale->installments_count ?: 'À vista' }}</dd>
                    <dt class="col-5 text-muted-2 fw-normal">Vendedor</dt><dd class="col-7">{{ $sale->user?->name ?? '—' }}</dd>
                    @can('admin')
                        @if ((float) $sale->commission > 0)
                            <dt class="col-5 text-muted-2 fw-normal">Comissão</dt><dd class="col-7">{{ money($sale->commission) }} ({{ number_format((float) $sale->commission_rate, 2, ',', '.') }}%)</dd>
                        @endif
                    @endcan
                </dl>
                @if ($sale->notes)<hr><p class="mb-0" style="white-space: pre-line">{{ $sale->notes }}</p>@endif
            </div>
        </div>
        @if ($sale->followup_at)
            <div class="panel mt-3">
                <div class="panel-header"><h2 class="panel-title">Pós-venda</h2>
                    <span @class(['pill', 'pill-success' => $sale->followup_at->lte(today()), 'pill-info' => $sale->followup_at->gt(today())])>{{ $sale->followup_at->gt(today()) ? 'agendado' : 'é hoje' }}</span>
                </div>
                <div class="panel-body small">Em {{ $sale->followup_at->format('d/m/Y') }} aparece em <strong>Hoje na sua loja</strong> o botão para perguntar no WhatsApp se deu tudo certo.</div>
            </div>
        @endif
        <div class="panel mt-3">
            <div class="panel-header"><h2 class="panel-title">Alterações desta venda</h2></div>
            @forelse ($history as $log)
                <div class="list-row small">
                    <span class="min-w-0"><span class="text-muted-2">{{ $log->created_at->format('d/m H:i') }} ·</span> <strong>{{ $log->user?->firstName() ?? 'Sistema' }}:</strong> {{ $log->description }}</span>
                </div>
            @empty
                <div class="panel-body small text-muted-2">Nenhuma alteração.</div>
            @endforelse
        </div>
        @include('sales._invoice')
    </div>
    <div class="col-lg-8">
        <div class="panel mb-3">
            <div class="panel-header"><h2 class="panel-title">Itens</h2></div>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Item</th><th class="num">Qtd.</th><th class="num">Preço un.</th><th class="num">Custo un.</th><th class="num">Total</th></tr></thead>
                    <tbody>
                        @foreach ($sale->items as $item)
                            <tr>
                                <td>@if ($item->product)<a href="{{ route('products.show', $item->product) }}">{{ $item->description }}</a>@else {{ $item->description }} @endif</td>
                                <td class="num">{{ $item->quantity }}</td>
                                <td class="num">{{ money($item->unit_price) }}</td>
                                <td class="num text-muted-2">{{ money($item->unit_cost) }}</td>
                                <td class="num">{{ money($item->total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr><td colspan="4" class="text-end">Subtotal</td><td class="num">{{ money($sale->subtotal) }}</td></tr>
                        @if ($sale->discount > 0)<tr><td colspan="4" class="text-end">Desconto</td><td class="num">− {{ money($sale->discount) }}</td></tr>@endif
                        <tr class="fw-bold"><td colspan="4" class="text-end">Total</td><td class="num">{{ money($sale->total) }}</td></tr>
                    </tfoot>
                </table>
            </div>
        </div>

        @if ($sale->installments->isNotEmpty())
            <div class="panel mb-3">
                <div class="panel-header"><h2 class="panel-title">Parcelas</h2></div>
                @include('partials.installments-table', ['installments' => $sale->installments->each->setRelation('customer', $sale->customer)])
            </div>
        @endif

        @if ($sale->exchanges->isNotEmpty())
            <div class="panel mb-3">
                <div class="panel-header"><h2 class="panel-title">Trocas</h2></div>
                <div class="panel-body exchange-list">
                    @foreach ($sale->exchanges as $exchange)
                        <div class="exchange-item">
                            <div class="exchange-head">
                                <strong>{{ $exchange->created_at->format('d/m/Y H:i') }}</strong>
                                <span class="small text-muted-2">{{ $exchange->user?->name }}</span>
                            </div>
                            <div class="exchange-cols">
                                <div>
                                    <div class="exchange-label is-out">Devolveu</div>
                                    @forelse ($exchange->returned as $row)<div>{{ $row['quantity'] }}x {{ $row['description'] }} <span class="text-muted-2">{{ money($row['total']) }}</span></div>@empty<div class="text-muted-2">—</div>@endforelse
                                </div>
                                <div>
                                    <div class="exchange-label is-in">Levou</div>
                                    @forelse ($exchange->added as $row)<div>{{ $row['quantity'] }}x {{ $row['description'] }} <span class="text-muted-2">{{ money($row['total']) }}</span></div>@empty<div class="text-muted-2">—</div>@endforelse
                                </div>
                            </div>
                            <div class="exchange-foot">{{ $exchange->settlementLabel() }}@if ($exchange->notes) · {{ $exchange->notes }}@endif</div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="panel">
            <div class="panel-header"><h2 class="panel-title">Pagamentos recebidos</h2></div>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Data</th><th>Referente a</th><th>Forma</th><th class="num">Valor</th></tr></thead>
                    <tbody>
                        @forelse ($sale->payments as $payment)
                            <tr>
                                <td>{{ $payment->paid_at->format('d/m/Y') }}</td>
                                <td>{{ $payment->installment ? 'Parcela '.$payment->installment->label() : ($payment->notes && str_contains($payment->notes, 'troca') ? $payment->notes : 'Entrada / à vista') }}</td>
                                <td>{{ $payment->payment_method->label() }}</td>
                                <td class="num {{ $payment->amount < 0 ? 'text-negative' : 'text-positive' }}">{{ money($payment->amount) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><x-empty message="Nenhum pagamento recebido ainda." /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@include('partials.pay-modal')
@include('partials.due-modal')
@endsection

@extends('layouts.app')

@section('title', 'Financeiro')

@section('actions')
    <a href="{{ route('reports.pdf', $period->query() + ['tipo' => 'resumo']) }}" target="_blank" class="btn btn-cta btn-cta-light"><span class="btn-cta-icon"><x-icon name="receipt" width="16" height="16" /></span>Relatório do período</a>
    <a href="{{ route('cash.index') }}" class="btn btn-cta btn-cta-light"><span class="btn-cta-icon"><x-icon name="wallet" width="16" height="16" /></span>{{ $cash ? 'Caixa aberto' : 'Abrir caixa' }}</a>
    <x-period :period="$period" :keep="['tipo', 'origem', 'q']" />
    <button type="button" class="btn btn-cta" data-bs-toggle="modal" data-bs-target="#transactionModal"><span class="btn-cta-icon"><x-icon name="plus" width="16" height="16" /></span>Novo lançamento</button>
@endsection

@section('content')
@php $s = $summary; $stock = $s['stock']; @endphp
{{-- Saldo em destaque e os quatro números do período num quadro 2 × 2 ao lado: sem cartões altos e vazios. --}}
<div class="row g-3 mb-3">
    <div class="col-12 col-xl-5"><x-stat class="stat-balance h-100" label="Saldo atual" :value="money($s['balance'])" hint="Saldo inicial + todas as entradas − todas as saídas" /></div>
    <div class="col-12 col-xl-7">
        <div class="row g-3 h-100">
            <div class="col-6"><x-stat class="h-100" label="Entradas" icon="arrow-in" accent="green" :value="money($s['received'])" tone="positive" /></div>
            <div class="col-6"><x-stat class="h-100" label="Saídas" icon="arrow-out" accent="rose" :value="money($s['spent'])" tone="negative" /></div>
            <div class="col-6"><x-stat class="h-100" label="Saldo do período" icon="wallet" accent="blue" :value="money($s['net'])" :tone="$s['net'] >= 0 ? 'positive' : 'negative'" /></div>
            <div class="col-6"><x-stat class="h-100" label="Lucro" icon="trend-up" accent="violet" :value="money($s['profit'])" hint="Lucro das vendas" /></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4"><x-stat class="h-100" label="Taxas do cartão" icon="dollar" accent="amber" :value="'− '.money($fees['fees'])" tone="negative" :hint="'De '.money($fees['gross']).' em cartão, cai na conta '.money($fees['net'])" /></div>
    <div class="col-md-4"><x-stat class="h-100" label="Lucro líquido" icon="trend-up" accent="green" :value="money($net['net'])" :tone="$net['net'] >= 0 ? 'positive' : 'negative'" :hint="'Lucro '.money($net['gross']).' − taxas − comissões '.money($net['commissions']).' − despesas '.money($net['expenses'])" /></div>
    <div class="col-md-4"><x-stat class="h-100" label="Atrasado" icon="clock" accent="rose" :value="money($overdue['total'])" :tone="$overdue['total'] > 0 ? 'negative' : null" :hint="$overdue['count'] ? $overdue['count'].' '.($overdue['count'] === 1 ? 'parcela' : 'parcelas').' · em média '.$overdue['avgDays'].' dias de atraso' : 'Nenhuma parcela atrasada'" /></div>
</div>

@php
    $fp = $forecast['points']; $fMax = max(1, max(array_map(fn ($p) => abs($p['balance']), $fp)));
@endphp
<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <section class="panel h-100">
            <div class="panel-header"><h2 class="panel-title">Caixa dos próximos 30 dias</h2><span class="small text-muted-2">previsão</span></div>
            <div class="panel-body">
                <div class="forecast-bars" role="img" aria-label="Saldo previsto: começa em {{ money($forecast['start']) }} e termina em {{ money($forecast['end']) }}; mais baixo em {{ $forecast['low']['date'] }}: {{ money($forecast['low']['balance']) }}">
                    @foreach ($fp as $pt)
                        <span @class(['is-low' => $pt['balance'] < 0 || $pt === $forecast['low'], 'has-in' => $pt['in'] > 0]) style="height: {{ max(3, round(abs($pt['balance']) / $fMax * 100)) }}%" title="{{ $pt['date'] }}: {{ money($pt['balance']) }}{{ $pt['in'] > 0 ? ' · entra '.money($pt['in']) : '' }}"></span>
                    @endforeach
                </div>
                <div class="d-flex justify-content-between small text-muted-2 mt-1"><span>hoje</span><span>{{ end($fp)['date'] }}</span></div>
                <div class="forecast-notes">
                    <div><span>Hoje</span><strong>{{ money($forecast['start']) }}</strong></div>
                    <div><span>Parcelas a receber</span><strong class="text-positive">+ {{ money($forecast['in']) }}</strong></div>
                    <div><span>Saídas (média {{ money($forecast['outPerDay']) }}/dia)</span><strong class="text-negative">− {{ money($forecast['outPerDay'] * count($fp)) }}</strong></div>
                    <div><span>Em 30 dias</span><strong @class(['text-negative' => $forecast['end'] < 0])>{{ money($forecast['end']) }}</strong></div>
                </div>
                <p @class(['small mt-2 mb-0', 'text-negative fw-semibold' => $forecast['low']['balance'] < 0, 'text-muted-2' => $forecast['low']['balance'] >= 0])>
                    Ponto mais baixo: {{ $forecast['low']['date'] }}, com {{ money($forecast['low']['balance']) }}.{{ $forecast['low']['balance'] < 0 ? ' Vai faltar dinheiro: cobre os atrasados ou adie uma compra.' : '' }}
                </p>
            </div>
        </section>
    </div>
    <div class="col-lg-5">
        <section class="panel h-100">
            <div class="panel-header"><h2 class="panel-title">Quem está atrasado</h2>@if ($overdue['count'])<span class="small text-muted-2">{{ $overdue['topShare'] }}% em {{ $overdue['top']->count() }} {{ $overdue['top']->count() === 1 ? 'cliente' : 'clientes' }}</span>@endif</div>
            @forelse ($overdue['top'] as $c)
                <div class="list-row"><span class="min-w-0 text-truncate">{{ $c['name'] }} <span class="small text-muted-2">· {{ $c['count'] }} {{ $c['count'] === 1 ? 'parcela' : 'parcelas' }}</span></span><span class="num text-negative fw-semibold">{{ money($c['total']) }}</span></div>
            @empty
                <x-empty icon="check" message="Ninguém atrasado." />
            @endforelse
            @if ($overdue['customers'] > 3)<div class="panel-body small text-muted-2 pt-2">E mais {{ $overdue['customers'] - 3 }} {{ $overdue['customers'] - 3 === 1 ? 'cliente' : 'clientes' }}.</div>@endif
            <div class="panel-body pt-2"><a href="{{ route('dashboard') }}#cobrancas" class="small fw-semibold">Cobrar no WhatsApp</a></div>
        </section>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-5">
        <div class="panel h-100">
            <div class="panel-header"><h2 class="panel-title">Resumo financeiro</h2></div>
            <div class="list-row"><span>Faturamento no período</span><span class="num fw-semibold">{{ money($s['revenue']) }}</span></div>
            <div class="list-row"><span>Recebido no período</span><span class="num text-positive">{{ money($s['received']) }}</span></div>
            <div class="list-row"><span>Total a receber</span><span class="num">{{ money($s['receivable']) }}</span></div>
            <div class="list-row"><span>Investido em produtos (estoque)</span><span class="num">{{ money($stock['invested']) }}</span></div>
            <div class="list-row"><span>Valor estimado de venda</span><span class="num">{{ money($stock['sale_value']) }}</span></div>
            <div class="list-row"><span>Lucro potencial do estoque</span><span class="num text-positive">{{ money($stock['potential_profit']) }}</span></div>
            @php $position = $s['balance'] + $s['receivable']; @endphp
            <div class="list-row fw-bold"><span>Situação geral (saldo + a receber)</span><span class="num {{ $position >= 0 ? 'text-positive' : 'text-negative' }}">{{ money($position) }}</span></div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="panel h-100">
            <div class="panel-header"><h2 class="panel-title">Por origem no período</h2></div>
            <div class="row g-0">
                @foreach (['entrada' => 'Entradas', 'saida' => 'Saídas'] as $type => $label)
                    <div class="col-md-6 {{ $type === 'entrada' ? 'border-end' : '' }}">
                        <div class="px-3 pt-3 pb-1 small fw-semibold text-muted-2">{{ $label }}</div>
                        @forelse ($byOrigin[$type] ?? [] as $row)
                            <div class="list-row"><span>{{ $origins[$row->origin] ?? $row->origin }}</span><span class="num {{ $type === 'entrada' ? 'text-positive' : 'text-negative' }}">{{ money($row->total) }}</span></div>
                        @empty
                            <div class="origin-empty"><x-icon :name="$type === 'entrada' ? 'arrow-in' : 'arrow-out'" width="18" height="18" /><span>{{ $type === 'entrada' ? 'Nenhuma entrada' : 'Nenhuma saída' }} neste período.</span></div>
                        @endforelse
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-header flex-wrap">
        <h2 class="panel-title">Fluxo de caixa</h2>
        <form method="GET" class="d-flex flex-wrap gap-2" data-no-lock>
            @foreach ($period->query() as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
            <div class="input-icon toolbar-search">
                <x-icon name="search" width="16" height="16" />
                <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Descrição">
            </div>
            <select name="tipo" class="form-select w-auto" aria-label="Tipo">
                <option value="">Entradas e saídas</option>
                <option value="entrada" @selected(request('tipo') === 'entrada')>Só entradas</option>
                <option value="saida" @selected(request('tipo') === 'saida')>Só saídas</option>
            </select>
            <select name="origem" class="form-select w-auto" aria-label="Origem">
                <option value="">Todas as origens</option>
                @foreach ($origins as $key => $label)
                    <option value="{{ $key }}" @selected(request('origem') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="btn btn-primary">Filtrar</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Data</th><th>Descrição</th><th>Origem</th><th>Categoria</th><th>Forma</th><th class="num">Valor</th><th><span class="visually-hidden">Ações</span></th></tr></thead>
            <tbody>
                @forelse ($transactions as $t)
                    <tr>
                        <td>{{ $t->date->format('d/m/Y') }}</td>
                        <td>{{ $t->description }}</td>
                        <td>{{ $t->originLabel() }}</td>
                        <td>{{ $t->categoryLabel() }}</td>
                        <td>{{ $t->payment_method?->label() ?? '—' }}</td>
                        <td class="num fw-semibold {{ $t->type->value === 'entrada' ? 'text-positive' : 'text-negative' }}">{{ $t->type->value === 'entrada' ? '+' : '−' }} {{ money($t->amount) }}</td>
                        <td class="text-end">
                            @if ($t->isManual())
                                <form method="POST" action="{{ route('finance.destroy', $t) }}" data-confirm="Excluir este lançamento?">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-link text-danger p-0">Excluir</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><x-empty message="Nenhuma movimentação no período." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $transactions->links() }}</div>

<div class="modal fade" id="transactionModal" tabindex="-1" aria-labelledby="transactionTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('finance.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <div class="modal-head"><span class="stat-icon accent-blue"><x-icon name="wallet" width="18" height="18" /></span><h5 class="modal-title" id="transactionTitle">Novo lançamento</h5></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted-2">Use para movimentações fora das vendas: aporte, retirada, despesa avulsa, estorno.</p>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label" for="t_type">Tipo</label>
                        <select name="type" id="t_type" class="form-select" required>
                            <option value="entrada">Entrada</option>
                            <option value="saida" selected>Saída</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="t_category">Categoria</label>
                        <select name="category" id="t_category" class="form-select" required></select>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="t_desc">Descrição</label>
                        <input type="text" name="description" id="t_desc" class="form-control" required maxlength="255">
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="t_amount">Valor</label>
                        <input type="text" name="amount" id="t_amount" class="form-control" inputmode="decimal" placeholder="0,00" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="t_date">Data</label>
                        <input type="date" name="date" id="t_date" class="form-control" value="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="t_method">Forma</label>
                        <select name="payment_method" id="t_method" class="form-select">
                            <option value="">—</option>
                            @foreach ($receivingMethods as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Voltar</button>
                <button type="submit" class="btn btn-primary">Registrar lançamento</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const categories = @json($categories);
    const type = document.getElementById('t_type');
    const category = document.getElementById('t_category');
    function fill() {
        category.innerHTML = '';
        Object.entries(categories[type.value] || {}).forEach(([value, label]) => category.add(new Option(label, value)));
    }
    type.addEventListener('change', fill);
    fill();
})();
</script>
@endpush

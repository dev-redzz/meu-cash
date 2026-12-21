@extends('layouts.app')

@section('title', 'Vendedores')

@section('actions')
    <x-period :period="$period" />
    <a href="{{ route('users.index') }}" class="btn btn-cta btn-cta-light"><span class="btn-cta-icon"><x-icon name="team" width="16" height="16" /></span>Definir comissões e metas</a>
@endsection

@section('content')
<div class="row g-3 mb-3">
    <div class="col-md-4"><x-stat label="Vendas no período" icon="cart" accent="blue" :value="$totals['sales']" :hint="$period->label()" /></div>
    <div class="col-md-4"><x-stat label="Faturamento" icon="dollar" accent="green" :value="money($totals['revenue'])" /></div>
    <div class="col-md-4"><x-stat label="Comissões a pagar" icon="team" accent="violet" :value="money($totals['commission'])" hint="Soma das comissões das vendas concluídas" /></div>
</div>

@if ($companyGoal)
    <div class="panel mb-3"><div class="panel-body">@include('partials.goal-bar', ['goal' => $companyGoal, 'title' => 'Meta da empresa neste mês'])</div></div>
@endif

<div class="row g-3 mb-3">
    <div class="col-xl-4">
        <section class="panel h-100">
            <div class="panel-header"><h2 class="panel-title">Esperando aprovação</h2><a href="{{ route('approvals.index') }}" class="small fw-semibold">Ver todas</a></div>
            @forelse ($approvals as $a)
                <div class="approval-row">
                    <div class="min-w-0 flex-grow-1">
                        <div class="fw-semibold small">{{ $a->typeLabel() }} · {{ $a->user?->firstName() }}</div>
                        <div class="small text-muted-2">{{ $a->summary }}</div>
                    </div>
                    <form method="POST" action="{{ route('approvals.refuse', $a) }}">@csrf<button class="btn btn-light btn-sm" aria-label="Recusar">Recusar</button></form>
                    <form method="POST" action="{{ route('approvals.approve', $a) }}">@csrf<button class="btn btn-success btn-sm">Aprovar</button></form>
                </div>
            @empty
                <x-empty icon="check" message="Nada esperando você." />
            @endforelse
        </section>
    </div>
    <div class="col-xl-8">
        <form method="POST" action="{{ route('sellers.categories') }}" class="panel h-100">
            @csrf @method('PUT')
            <div class="panel-header"><h2 class="panel-title">Metas e comissão por categoria</h2><button class="btn btn-sm btn-cta"><span class="btn-cta-icon"><x-icon name="check" width="14" height="14" /></span>Salvar</button></div>
            @if ($categories->isEmpty())
                <x-empty icon="layers" message="Crie categorias de produto para definir metas e comissões por categoria." />
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Categoria</th><th style="width: 150px">Meta do mês</th><th style="min-width: 180px">Vendido no mês</th><th style="width: 120px">Comissão</th></tr></thead>
                        <tbody>
                            @foreach ($categories as $cat)
                                @php $g = $categoryGoals->first(fn ($x) => $x->category->id === $cat->id); @endphp
                                <tr>
                                    <td class="fw-semibold">{{ $cat->name }}</td>
                                    <td><input type="text" inputmode="decimal" name="goal[{{ $cat->id }}]" value="{{ $cat->monthly_goal ? number_format((float) $cat->monthly_goal, 2, ',', '.') : '' }}" class="form-control form-control-sm" placeholder="Sem meta" aria-label="Meta do mês de {{ $cat->name }}"></td>
                                    <td>
                                        @if ($g)
                                            <div class="goal-track goal-track-sm"><div class="goal-fill {{ $g->progress >= 100 ? 'is-done' : ($g->progress >= 60 ? 'is-good' : '') }}" style="width: {{ min(100, $g->progress) }}%"></div></div>
                                            <div class="small text-muted-2 mt-1">{{ number_format($g->progress, 0, ',', '.') }}% · {{ money($g->done) }}</div>
                                        @else
                                            <span class="small text-muted-2">—</span>
                                        @endif
                                    </td>
                                    <td><div class="input-group input-group-sm"><input type="text" inputmode="decimal" name="rate[{{ $cat->id }}]" value="{{ $cat->commission_rate !== null ? rtrim(rtrim(number_format((float) $cat->commission_rate, 2, ',', ''), '0'), ',') : '' }}" class="form-control" placeholder="—" title="Em branco: usa a comissão do vendedor" aria-label="Comissão de {{ $cat->name }}"><span class="input-group-text">%</span></div></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="panel-body small text-muted-2 pt-2">Comissão em branco usa a do vendedor. Com valor, vale para qualquer vendedor nos produtos dessa categoria.</div>
            @endif
        </form>
    </div>
</div>

<div class="panel">
    <div class="panel-header"><h2 class="panel-title">Ranking e produtividade</h2><span class="small text-muted-2">Equipe: ticket {{ money($team->ticket) }} · desconto {{ number_format($team->discount_pct, 1, ',', '.') }}% · {{ number_format($team->items_per_sale, 1, ',', '.') }} itens por venda</span></div>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Vendedor</th>
                    <th class="num">Vendas</th>
                    <th class="num">Faturamento</th>
                    <th class="num">Lucro</th>
                    <th class="num">Comissão</th>
                    <th class="num">Ticket médio</th>
                    <th class="num">Desconto médio</th>
                    <th class="num">Itens/venda</th>
                    <th style="min-width: 170px">Meta do mês</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                @include('partials.avatar', ['person' => $row->user, 'size' => 30])
                                <div>
                                    <div class="fw-semibold">{{ $row->user->name }}</div>
                                    <div class="small text-muted-2">{{ (float) $row->user->commission_rate > 0 ? number_format((float) $row->user->commission_rate, 2, ',', '.').'% de comissão' : 'Sem comissão' }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="num">{{ $row->sales }}</td>
                        <td class="num fw-semibold">{{ money($row->revenue) }}</td>
                        <td class="num">{{ money($row->profit) }}</td>
                        <td class="num text-positive fw-semibold">{{ money($row->commission) }}</td>
                        <td class="num">{{ money($row->ticket) }}</td>
                        <td @class(['num', 'text-negative fw-semibold' => $row->sales && $row->discount_pct > $team->discount_pct + 2])>{{ $row->sales ? number_format($row->discount_pct, 1, ',', '.').'%' : '—' }}</td>
                        <td class="num">{{ $row->sales ? number_format($row->items_per_sale, 1, ',', '.') : '—' }}</td>
                        <td>
                            @if ($row->progress !== null)
                                <div class="goal-track goal-track-sm"><div class="goal-fill {{ $row->progress >= 100 ? 'is-done' : ($row->progress >= 60 ? 'is-good' : '') }}" style="width: {{ min(100, $row->progress) }}%"></div></div>
                                <div class="small text-muted-2 mt-1">{{ number_format($row->progress, 0, ',', '.') }}% · {{ money($row->month_revenue) }} de {{ money($row->goal) }}</div>
                            @else
                                <span class="small text-muted-2">Sem meta</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9"><x-empty message="Nenhum vendedor encontrado." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

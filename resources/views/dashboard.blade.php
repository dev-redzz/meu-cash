@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Olá, '.auth()->user()->firstName())
@section('subtitle', ucfirst(now()->locale('pt_BR')->translatedFormat('l, j \\d\\e F')).' · '.$period->label())

@section('actions')
    <x-period :period="$period" />
    <button type="button" class="btn btn-cta btn-cta-light" data-bs-toggle="modal" data-bs-target="#customizeModal"><span class="btn-cta-icon"><x-icon name="sliders" width="16" height="16" /></span>Personalizar</button>
@endsection

@php
    $s = $summary;
    $ticket = $s['sales_count'] > 0 ? $s['revenue'] / $s['sales_count'] : 0;
    $margin = $s['revenue'] > 0 ? $s['profit'] / $s['revenue'] * 100 : null;
    $hasSeries = collect($series)->contains(fn ($p) => $p['revenue'] > 0 || $p['profit'] != 0 || $p['previous'] > 0);
    $methodsTotal = $methods->sum('total');
    $soldMax = max(1, $sold->max('revenue') ?? 0);
    $show = fn ($key) => ! in_array($key, $hidden, true);
    $change = fn ($value, $inverse = false) => $value === null ? null : ['value' => $value, 'good' => $inverse ? $value <= 0 : $value >= 0];
@endphp

@section('content')
<div class="dash2">
    @if ($latestNews)
        <div class="news-card">
            <span class="news-card-icon"><x-icon name="sparkles" width="18" height="18" /></span>
            <div class="min-w-0 flex-grow-1">
                <div class="news-card-title">Novidade: {{ $latestNews->title }}</div>
                <div class="news-card-body">{{ $latestNews->body }}</div>
            </div>
            <a href="{{ route('news.index') }}" class="btn btn-light btn-sm flex-shrink-0">Ver novidades</a>
            <form method="POST" action="{{ route('news.seen') }}" class="flex-shrink-0">@csrf<button class="btn-close" aria-label="Fechar novidade"></button></form>
        </div>
    @endif

    @if ($headline && $show('resumo'))
        <div class="dash-headline is-{{ $headline['tone'] }}">
            <x-icon :name="$headline['tone'] === 'success' ? 'trend-up' : ($headline['tone'] === 'info' ? 'sparkles' : 'trend-down')" width="18" height="18" />
            <div class="min-w-0">
                <div class="dash-headline-title">{{ $headline['title'] }}</div>
                @if ($headline['details'])<div class="dash-headline-text">{{ $headline['details'] }}</div>@endif
            </div>
        </div>
    @endif

    <div class="dash2-top">
        <section class="panel dash2-perf">
            <div class="dash2-perf-head">
                <div class="min-w-0">
                    <div class="dash2-eyebrow">Faturamento no período</div>
                    <div class="dash2-hero">
                        <span class="dash2-hero-value">{{ money($s['revenue']) }}</span>
                        @if ($c = $change($changes['revenue']))
                            <span @class(['dash2-delta', 'is-up' => $c['good'], 'is-down' => ! $c['good']]) title="Comparado com {{ $compare->shortLabel() }}">
                                <x-icon :name="$c['value'] >= 0 ? 'trend-up' : 'trend-down'" width="14" height="14" />
                                {{ $c['value'] >= 0 ? '+' : '' }}{{ number_format($c['value'], 1, ',', '.') }}%
                            </span>
                        @endif
                    </div>
                    <div class="dash2-hero-note">
                        @if ($c)<span class="d-none d-sm-inline">vs. {{ $compare->shortLabel() }} · </span>@endif
                        @if ($today['count'] > 0)
                            Hoje: <strong>{{ money($today['total']) }}</strong> em {{ $today['count'] }} {{ $today['count'] === 1 ? 'venda' : 'vendas' }}
                        @else
                            Nenhuma venda hoje ainda
                        @endif
                    </div>
                </div>
                <a href="{{ route('sales.create') }}" class="btn btn-cta btn-cta-sm dash2-new"><span class="btn-cta-icon"><x-icon name="plus" width="14" height="14" /></span>Nova venda</a>
            </div>

            <dl class="dash2-metrics">
                <div><dt>Vendas</dt><dd>{{ $s['sales_count'] }}</dd></div>
                <div><dt>Ticket médio</dt><dd>{{ money($ticket) }}</dd></div>
                <div>
                    <dt>Lucro</dt>
                    <dd @class(['text-positive' => $s['profit'] > 0, 'text-negative' => $s['profit'] < 0])>{{ money($s['profit']) }}</dd>
                </div>
                <div><dt>Margem</dt><dd>{{ $margin === null ? '—' : number_format($margin, 1, ',', '.').'%' }}</dd></div>
            </dl>

            <div class="dash2-chart-wrap">
                <div class="dash2-legend" role="group" aria-label="Mostrar no gráfico">
                    <button type="button" aria-pressed="true" data-series="revenue"><i class="is-revenue"></i>Faturamento</button>
                    <button type="button" aria-pressed="true" data-series="profit"><i class="is-profit"></i>Lucro</button>
                    <button type="button" aria-pressed="true" data-series="previous"><i class="is-previous"></i>Período anterior</button>
                </div>
                @if ($hasSeries)
                    <div class="dash2-chart" data-dash-chart='@json($series)' role="img" aria-label="Gráfico de faturamento e lucro por {{ count($series) > 0 && str_contains($series[0]['label'], '/') ? 'dia' : 'mês' }} no período"></div>
                    <table class="visually-hidden">
                        <caption>Faturamento e lucro no período</caption>
                        <thead><tr><th>Data</th><th>Faturamento</th><th>Lucro</th><th>Vendas</th><th>Período anterior</th></tr></thead>
                        <tbody>
                            @foreach ($series as $point)
                                <tr><td>{{ $point['title'] }}</td><td>{{ money($point['revenue']) }}</td><td>{{ money($point['profit']) }}</td><td>{{ $point['count'] }}</td><td>{{ $point['previous'] === null ? '—' : money($point['previous']) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="dash2-chart-empty">
                        <x-icon name="chart" width="26" height="26" />
                        <span>As vendas do período aparecem aqui em forma de gráfico.</span>
                    </div>
                @endif
            </div>
        </section>

        <div class="dash2-side">
            <section class="dash2-balance">
                <img src="{{ asset('img/logo-icon.png') }}" alt="" class="dash2-balance-mark">
                <div class="dash2-balance-label">Saldo em caixa</div>
                <div class="dash2-balance-value">{{ money($s['balance']) }}</div>
                <div class="dash2-balance-rows">
                    <div><span>Entrou no período</span><strong>+ {{ money($s['received']) }}</strong></div>
                    <div><span>Saiu no período</span><strong>− {{ money($s['spent']) }}</strong></div>
                </div>
            </section>

            <section class="panel dash2-receivable">
                <div class="d-flex align-items-start justify-content-between gap-2">
                    <div>
                        <div class="dash2-eyebrow">A receber</div>
                        <div class="dash2-receivable-value">{{ money($s['receivable']) }}</div>
                    </div>
                    <span class="stat-icon accent-amber"><x-icon name="clock" width="18" height="18" /></span>
                </div>
                @if ($overdueCount > 0)
                    <div class="dash2-split" aria-hidden="true">
                        <span class="is-late" style="width: {{ $s['receivable'] > 0 ? max(4, min(100, round($overdueTotal / $s['receivable'] * 100))) : 0 }}%"></span>
                    </div>
                    <div class="small mt-2"><span class="text-negative fw-semibold">{{ money($overdueTotal) }} atrasado</span> <span class="text-muted-2">em {{ $overdueCount }} {{ $overdueCount === 1 ? 'parcela' : 'parcelas' }}</span></div>
                @else
                    <div class="small text-muted-2 mt-2">Nenhuma parcela atrasada.</div>
                @endif
            </section>

            @if ($myGoal)
                <section class="panel dash2-goals">
                    @foreach ([['Sua meta', $myGoal]] as [$title, $goal])
                        @php $pct = min(100, $goal->progress); $deg = round($pct * 3.6); @endphp
                        <div class="dash2-goal">
                            <div class="dash2-ring" style="--deg: {{ $deg }}deg" role="img" aria-label="{{ $title }}: {{ number_format($goal->progress, 0, ',', '.') }}%">
                                <span>{{ number_format($goal->progress, 0, ',', '.') }}%</span>
                            </div>
                            <div class="min-w-0">
                                <a href="{{ route('sellers.mine') }}" class="fw-semibold text-body">{{ $title }} no mês</a>
                                <div class="small text-muted-2">{{ money($goal->done) }} de {{ money($goal->goal) }}</div>
                                <div class="small {{ $goal->missing > 0 ? 'text-muted-2' : 'text-positive fw-semibold' }}">{{ $goal->missing > 0 ? 'Faltam '.money($goal->missing).' · '.money($goal->per_day).'/dia' : 'Meta batida' }}</div>
                            </div>
                        </div>
                    @endforeach
                </section>
            @endif
        </div>
    </div>

    {{-- Hoje na sua loja (logo abaixo do faturamento): a folha do dia, com a meta do mês, o que fazer (e marcar como feito) e o resumo para o WhatsApp. --}}
    @php
        $now = now()->locale('pt_BR');
        $total = count($tasks);
        $doneCount = collect($tasks)->whereNotNull('done')->count();
        $open = $total - $doneCount;
        $iconFor = ['late' => 'alert', 'today' => 'calendar', 'stock' => 'box', 'setup' => 'sparkles', 'order' => 'bag'];
    @endphp
    @if ($show('hoje'))
    <section @class(['today-board', 'is-clear' => ! $open]) aria-labelledby="today-title" data-today>
        <div class="today-date" aria-hidden="true">
            <span class="today-day">{{ $now->format('d') }}</span>
            <span class="today-week">{{ ucfirst($now->translatedFormat('l')) }}</span>
            <span class="today-month">{{ $now->translatedFormat('F') }}</span>
        </div>
        <div class="today-body">
            <header class="today-head">
                <div class="min-w-0">
                    <h2 id="today-title" class="today-title">Hoje na sua loja</h2>
                    <p class="today-sub" data-today-sub>
                        @if (! $total)
                            Tudo em dia. Nenhuma cobrança vencendo e nada para repor.
                        @elseif (! $open)
                            Tudo feito por hoje.
                        @else
                            {{ $doneCount }} de {{ $total }} {{ $total === 1 ? 'feita' : 'feitas' }}
                        @endif
                    </p>
                </div>
            </header>

            @if ($companyGoal)
                @php
                    $pct = min(100, $companyGoal->progress);
                    $ahead = $companyGoal->progress >= $pace;
                @endphp
                <div class="today-goal">
                    <div class="today-goal-top">
                        <span><strong>{{ money($companyGoal->done) }}</strong> de {{ money($companyGoal->goal) }} na meta do mês</span>
                    </div>
                    <div class="today-goal-bar" role="img" aria-label="Meta do mês: {{ number_format($companyGoal->progress, 0, ',', '.') }}% vendido; o ritmo para hoje seria {{ number_format($pace, 0, ',', '.') }}%">
                        <span class="today-goal-fill" style="width: {{ $pct }}%"></span>
                        <span class="today-goal-pace" style="left: {{ min(100, $pace) }}%" title="Onde deveria estar hoje"></span>
                    </div>
                    <p class="today-goal-note">
                        @if ($companyGoal->missing <= 0)
                            <strong class="is-ahead">Meta batida.</strong> Tudo o que vender agora é extra.
                        @else
                            <strong @class(['is-ahead' => $ahead, 'is-behind' => ! $ahead])>{{ $ahead ? 'À frente do ritmo.' : 'Atrás do ritmo.' }}</strong>
                            Faltam {{ money($companyGoal->missing) }} em {{ $companyGoal->days_left }} {{ $companyGoal->days_left === 1 ? 'dia' : 'dias' }}, uns {{ money($companyGoal->per_day) }} por dia.
                        @endif
                    </p>
                </div>
            @elseif (auth()->user()->isAdmin())
                <p class="today-goal-empty"><a href="{{ route('settings.edit') }}#monthly_goal">Definir a meta de vendas do mês</a> para acompanhar o ritmo aqui.</p>
            @endif

            @if ($total)
                <ul class="today-list">
                    @foreach ($tasks as $task)
                        <li @class(['today-item', 'is-'.$task['tone'], 'is-done' => $task['done']]) data-today-item="{{ $task['key'] }}">
                            <form method="POST" action="{{ route('today.check') }}" class="today-check-form">
                                @csrf
                                <input type="hidden" name="key" value="{{ $task['key'] }}">
                                <input type="hidden" name="done" value="{{ $task['done'] ? 0 : 1 }}">
                                <button type="submit" class="today-check" aria-pressed="{{ $task['done'] ? 'true' : 'false' }}" @disabled($task['locked'])
                                        aria-label="{{ $task['done'] ? 'Desmarcar' : 'Marcar como feito' }}: {{ $task['title'] }}">
                                    <x-icon name="check" width="14" height="14" />
                                </button>
                            </form>
                            <div class="today-text">
                                <p class="today-item-title">{{ $task['title'] }}</p>
                                <p class="today-item-desc">{{ $task['text'] }}</p>
                            </div>
                            @if ($task['done'])
                                <span class="today-chip is-done">{{ $task['doneLabel'] }} {{ $task['done'] }}</span>
                            @elseif ($task['action'])
                                <a href="{{ $task['action']['url'] }}" @class(['today-chip', 'is-wa' => $task['action']['whatsapp'] ?? false]) @if ($task['action']['external'] ?? false) target="_blank" rel="noopener" data-today-remind @endif>
                                    @if ($task['action']['whatsapp'] ?? false)<x-icon name="whatsapp" width="14" height="14" />@endif{{ $task['action']['label'] }}<span class="visually-hidden">: {{ $task['title'] }}</span>
                                </a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>
    @endif

    @if ($show('atencao') && $attention)
        <section class="panel dash-attention" aria-labelledby="attention-title">
            <header class="dash2-card-head">
                <h2 class="panel-title" id="attention-title">Precisa de atenção</h2>
                <span class="small text-muted-2">agora</span>
            </header>
            <div class="dash-attention-list">
                @foreach ($attention as $item)
                    <a href="{{ $item['url'] }}" class="dash-attention-item is-{{ $item['tone'] }}">
                        <span class="dash-attention-icon"><x-icon :name="$item['icon']" width="16" height="16" /></span>
                        <span class="dash-attention-title">{{ $item['title'] }}</span>
                        <span class="dash-attention-value">{{ $item['value'] }}</span>
                        <x-icon name="chevron-right" width="16" height="16" class="text-muted-2 flex-none" />
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Desempenho + saldo --}}
    {{-- Cobranças, mais vendidos, formas de pagamento --}}
    @php $row3 = collect(['cobrancas', 'vendidos', 'pagamentos'])->filter($show)->count(); $row2 = collect(['recentes', 'movimentacoes'])->filter($show)->count(); @endphp
    @if ($row3)
    <div class="dash2-row dash2-row-3 is-{{ $row3 }}">
        @if ($show('cobrancas'))
        <section class="panel dash2-card" data-tabs id="cobrancas" tabindex="-1">
            <header class="dash2-card-head">
                <h2 class="panel-title">Cobranças</h2>
                <div class="dash2-tabs" role="tablist">
                    <button type="button" role="tab" class="active" aria-selected="true" data-tab="late">Atrasadas @if ($overdueCount)<span class="is-late">{{ $overdueCount }}</span>@endif</button>
                    <button type="button" role="tab" aria-selected="false" data-tab="next">Próximas</button>
                </div>
            </header>
            <div data-tab-panel="late">
                @forelse ($overdue as $installment)
                    <div class="dash2-line">
                        <span class="dash2-avatar is-late">{{ mb_strtoupper(mb_substr($installment->customer?->name ?? '?', 0, 1)) }}</span>
                        <a href="{{ $installment->originUrl() }}" class="min-w-0 flex-grow-1 text-body">
                            <span class="dash2-line-title">{{ $installment->customer?->name ?? 'Sem cliente' }}</span>
                            <span class="dash2-line-sub">{{ $installment->sale?->code }} · parcela {{ $installment->label() }}</span>
                        </a>
                        <span class="dash2-line-end">
                            <span class="dash2-line-value">{{ money($installment->amount) }}</span>
                            <span class="dash2-line-late">{{ $installment->daysOverdue() }} {{ $installment->daysOverdue() === 1 ? 'dia' : 'dias' }}</span>
                        </span>
                        @if ($installment->customer)
                            <a href="{{ route('installments.whatsapp', $installment) }}" target="_blank" rel="noopener" class="icon-btn icon-btn-whatsapp" title="Cobrar no WhatsApp" aria-label="Cobrar {{ $installment->customer->name }} no WhatsApp"><x-icon name="whatsapp" width="16" height="16" /></a>
                        @endif
                    </div>
                @empty
                    <x-empty icon="check" message="Nenhuma parcela atrasada." />
                @endforelse
            </div>
            <div data-tab-panel="next" hidden>
                @forelse ($upcoming as $installment)
                    @php $days = (int) now()->startOfDay()->diffInDays($installment->due_date, false); @endphp
                    <div class="dash2-line">
                        <span class="dash2-date"><strong>{{ $installment->due_date->format('d') }}</strong>{{ $installment->due_date->translatedFormat('M') }}</span>
                        <a href="{{ $installment->originUrl() }}" class="min-w-0 flex-grow-1 text-body">
                            <span class="dash2-line-title">{{ $installment->customer?->name ?? 'Sem cliente' }}</span>
                            <span class="dash2-line-sub">{{ $installment->sale?->code }} · parcela {{ $installment->label() }}</span>
                        </a>
                        <span class="dash2-line-end">
                            <span class="dash2-line-value">{{ money($installment->amount) }}</span>
                            <span @class(['dash2-line-due', 'is-soon' => $days <= 1])>{{ $days === 0 ? 'hoje' : ($days === 1 ? 'amanhã' : 'em '.$days.' dias') }}</span>
                        </span>
                    </div>
                @empty
                    <x-empty icon="calendar" message="Nenhuma parcela a vencer." />
                @endforelse
            </div>
        </section>
        @endif

        @if ($show('vendidos'))
        <section class="panel dash2-card">
            <header class="dash2-card-head">
                <h2 class="panel-title">Mais vendidos</h2>
                <a href="{{ route('products.index') }}" class="small fw-semibold">Produtos</a>
            </header>
            @forelse ($sold as $i => $item)
                <div class="dash2-rank">
                    <span class="dash2-rank-pos">{{ $i + 1 }}</span>
                    @if ($item->product && ($itemPhoto = $item->product->displayPhotoUrls()[0] ?? null))
                        <img src="{{ $itemPhoto }}" alt="" class="thumb" onerror="this.classList.add('img-missing')">
                    @else
                        <span class="thumb thumb-empty"><x-icon name="box" width="16" height="16" /></span>
                    @endif
                    <div class="min-w-0 flex-grow-1">
                        <div class="d-flex justify-content-between gap-2">
                            @if ($item->product)
                                <a href="{{ route('products.show', $item->product) }}" class="dash2-line-title text-body">{{ $item->description }}</a>
                            @else
                                <span class="dash2-line-title">{{ $item->description }}</span>
                            @endif
                            <span class="dash2-line-value">{{ money($item->revenue) }}</span>
                        </div>
                        <div class="dash2-bar"><span style="width: {{ max(3, round($item->revenue / $soldMax * 100)) }}%"></span></div>
                        <div class="dash2-line-sub">{{ $item->qty }} {{ $item->qty === 1 ? 'unidade' : 'unidades' }}</div>
                    </div>
                </div>
            @empty
                <x-empty icon="box" message="Nenhum produto vendido no período." />
            @endforelse
        </section>
        @endif

        @if ($show('pagamentos'))
        <section class="panel dash2-card">
            <header class="dash2-card-head">
                <h2 class="panel-title">Formas de pagamento</h2>
            </header>
            @forelse ($methods as $method)
                @php $share = $methodsTotal > 0 ? $method->total / $methodsTotal * 100 : 0; @endphp
                <div class="dash2-method">
                    <div class="d-flex justify-content-between gap-2">
                        <span class="fw-semibold">{{ $method->label }}</span>
                        <span class="dash2-line-value">{{ number_format($share, 0, ',', '.') }}%</span>
                    </div>
                    <div class="dash2-bar"><span style="width: {{ max(2, round($share)) }}%"></span></div>
                    <div class="dash2-line-sub">{{ money($method->total) }} · {{ $method->count }} {{ $method->count === 1 ? 'venda' : 'vendas' }}</div>
                </div>
            @empty
                <x-empty icon="wallet" message="Sem vendas no período." />
            @endforelse
        </section>
        @endif
    </div>
    @endif

    {{-- Vendas recentes e movimentações --}}
    @if ($row2)
    <div class="dash2-row dash2-row-2 is-{{ $row2 }}">
        @if ($show('recentes'))
        <section class="panel dash2-card">
            <header class="dash2-card-head">
                <h2 class="panel-title">Vendas recentes</h2>
                <a href="{{ route('sales.index') }}" class="small fw-semibold">Ver todas</a>
            </header>
            @forelse ($recentSales as $sale)
                <a href="{{ route('sales.show', $sale) }}" class="dash2-line is-link">
                    <span class="dash2-avatar">{{ mb_strtoupper(mb_substr($sale->customerName(), 0, 1)) }}</span>
                    <span class="min-w-0 flex-grow-1">
                        <span class="dash2-line-title">{{ $sale->customerName() }}</span>
                        <span class="dash2-line-sub">{{ $sale->code }} · {{ $sale->sale_date->format('d/m/Y') }} · {{ (int) $sale->units }} {{ (int) $sale->units === 1 ? 'item' : 'itens' }}</span>
                    </span>
                    @if ($sale->status->value !== 'concluida')<x-status :value="$sale->status" />@endif
                    <span class="dash2-line-value">{{ money($sale->total) }}</span>
                    <x-icon name="chevron-right" width="16" height="16" class="text-muted-2 flex-none" />
                </a>
            @empty
                <x-empty icon="cart" message="Nenhuma venda registrada.">
                    <a href="{{ route('sales.create') }}" class="btn btn-cta btn-cta-sm mt-2"><span class="btn-cta-icon"><x-icon name="plus" width="14" height="14" /></span>Registrar a primeira venda</a>
                </x-empty>
            @endforelse
        </section>
        @endif

        @if ($show('movimentacoes'))
        <section class="panel dash2-card">
            <header class="dash2-card-head">
                <h2 class="panel-title">Movimentações</h2>
                @can('admin')<a href="{{ route('finance.index') }}" class="small fw-semibold">Fluxo de caixa</a>@endcan
            </header>
            @forelse ($transactions as $t)
                @php $in = $t->type === $entrada; @endphp
                <div class="dash2-line">
                    <span class="timeline-icon {{ $in ? 'is-in' : 'is-out' }}"><x-icon :name="$in ? 'arrow-in' : 'arrow-out'" width="14" height="14" /></span>
                    <span class="min-w-0 flex-grow-1">
                        <span class="dash2-line-title">{{ $t->description }}</span>
                        <span class="dash2-line-sub">{{ $t->date->format('d/m/Y') }} · {{ $t->originLabel() }}</span>
                    </span>
                    <span class="dash2-line-value {{ $in ? 'text-positive' : 'text-negative' }}">{{ $in ? '+' : '−' }} {{ money($t->amount) }}</span>
                </div>
            @empty
                <x-empty icon="wallet" message="Nenhuma movimentação ainda." />
            @endforelse
        </section>
        @endif
    </div>
    @endif
</div>

<div class="modal fade" id="customizeModal" tabindex="-1" aria-labelledby="customizeTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('dashboard.customize') }}" class="modal-content">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <div class="modal-head"><span class="stat-icon accent-blue"><x-icon name="sliders" width="18" height="18" /></span><h5 class="modal-title" id="customizeTitle">Personalizar painel</h5></div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted-2">Escolha os quadros que aparecem no seu painel. Vale só para você; o faturamento e o saldo ficam sempre.</p>
                <div class="customize-list">
                    @foreach ($blocks as $key => $label)
                        <label class="customize-item">
                            <span>{{ $label }}</span>
                            <span class="form-check form-switch m-0"><input class="form-check-input" type="checkbox" role="switch" name="blocks[]" value="{{ $key }}" @checked($show($key))></span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-cta"><span class="btn-cta-icon"><x-icon name="check" width="16" height="16" /></span>Salvar</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/dashboard.js') }}?v=3" defer></script>
@endpush

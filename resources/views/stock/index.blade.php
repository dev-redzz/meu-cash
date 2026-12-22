@extends('layouts.app')

@section('title', 'Estoque')

@section('actions')
    <a href="{{ route('stock.inventory') }}" class="btn btn-cta btn-cta-light"><span class="btn-cta-icon"><x-icon name="barcode" width="16" height="16" /></span>Fazer inventário</a>
    <a href="{{ route('products.create') }}" class="btn btn-cta"><span class="btn-cta-icon"><x-icon name="plus" width="16" height="16" /></span>Novo produto</a>
@endsection

@section('content')
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><x-stat label="Unidades em estoque" icon="box" accent="blue" :value="$totals['units']" hint="Disponível, reservado e manutenção" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Total investido" icon="arrow-out" accent="amber" :value="money($totals['invested'])" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Valor estimado de venda" icon="dollar" accent="green" :value="money($totals['sale_value'])" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Lucro potencial" icon="trend-up" accent="violet" :value="money($totals['potential'])" tone="positive" /></div>
</div>

@if ($stale['items']->isNotEmpty())
    <section class="panel mb-3">
        <header class="form-section-head">
            <span class="stat-icon accent-amber"><x-icon name="clock" width="18" height="18" /></span>
            <div class="min-w-0">
                <h2 class="panel-title">Produtos parados</h2>
                <p class="form-section-desc">Em estoque e sem vender há 30 dias ou mais · {{ money($stale['invested']) }} parados no estoque.</p>
            </div>
            <nav class="status-chips ms-auto" aria-label="Ver parados">
                @foreach ([30 => 'dot-info', 60 => 'dot-warning', 90 => 'dot-danger'] as $days => $dot)
                    <a href="{{ route('stock.index', ['parados' => $days]) }}" @class(['status-chip', $dot, 'active' => (int) ($filters['parados'] ?? 0) === $days])>{{ $days }}+ dias <span>{{ collect($stale['groups'])->filter(fn ($n, $d) => $d >= $days)->sum() }}</span></a>
                @endforeach
            </nav>
        </header>
        <ul class="entry-list stale-list">
            @foreach ($stale['items'] as $p)
                <li>
                    <div class="min-w-0 flex-grow-1">
                        <a href="{{ route('products.show', $p) }}" class="fw-semibold text-body">{{ $p->fullName() }}</a>
                        <div class="small text-muted-2">{{ $p->quantity }} un. · {{ money($p->stockInvested()) }} investido · {{ $p->never_sold ? 'nunca vendeu' : 'última venda há '.$p->stale_days.' dias' }}</div>
                    </div>
                    <span @class(['pill', 'pill-danger' => $p->stale_days >= 90, 'pill-warning' => $p->stale_days >= 60 && $p->stale_days < 90, 'pill-info' => $p->stale_days < 60])>{{ $p->stale_days }} dias</span>
                </li>
            @endforeach
        </ul>
    </section>
@endif

<div class="panel">
    <div class="panel-toolbar">
        <nav class="status-chips" aria-label="Filtrar por status">
            <a href="{{ route('stock.index', collect(request()->query())->except(['status', 'page'])->all()) }}" @class(['status-chip', 'active' => ($filters['status'] ?? '') === ''])>Todos</a>
            @foreach ($byStatus as $value => $info)
                <a href="{{ route('stock.index', collect(request()->query())->except(['status', 'page'])->all() + ['status' => $value]) }}" @class(['status-chip', 'dot-'.$info['status']->color(), 'active' => ($filters['status'] ?? '') === $value])>
                    {{ $info['status']->label() }} <span>{{ $info['units'] }}</span>
                </a>
            @endforeach
        </nav>
    </div>
    @include('products._filters', ['withStatus' => false])
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Produto</th>
                    <th>Categoria</th>
                    <th>Status</th>
                    <th class="num">Qtd.</th>
                    <th class="num">Custo un.</th>
                    <th class="num">Preço un.</th>
                    <th class="num">Investido</th>
                    <th class="num">Venda estimada</th>
                    <th class="num">Lucro potencial</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td class="wrap stock-name"><a href="{{ route('products.show', $product) }}" class="fw-semibold">{{ $product->baseName() }}</a>@if ($product->variantLabel()) <span class="variant-tag">{{ $product->variantLabel() }}</span>@endif @if ($product->brand)<div class="small text-muted-2">{{ $product->brand }}</div>@endif</td>
                        <td>{{ $product->category?->name ?? '—' }}</td>
                        <td><x-status :value="$product->status" /></td>
                        <td class="num">{{ $product->quantity }}</td>
                        <td class="num">{{ money($product->unitCost()) }}</td>
                        <td class="num">{{ money($product->sale_price) }}</td>
                        <td class="num">{{ money($product->stockInvested()) }}</td>
                        <td class="num">{{ money($product->stockSaleValue()) }}</td>
                        <td class="num text-positive">{{ money($product->stockSaleValue() - $product->stockInvested()) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9"><x-empty message="Nenhum produto neste filtro." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($products->hasPages())<div class="panel-body border-top">{{ $products->links() }}</div>@endif
</div>
@endsection

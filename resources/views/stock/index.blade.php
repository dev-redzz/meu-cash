@extends('layouts.app')

@section('title', 'Estoque')

@section('actions')
    <a href="{{ route('products.create') }}" class="btn btn-cta"><span class="btn-cta-icon"><x-icon name="plus" width="16" height="16" /></span>Novo produto</a>
@endsection

@section('content')
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><x-stat label="Unidades em estoque" icon="box" accent="blue" :value="$totals['units']" hint="Disponível, reservado e manutenção" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Total investido" icon="arrow-out" accent="amber" :value="money($totals['invested'])" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Valor estimado de venda" icon="dollar" accent="green" :value="money($totals['sale_value'])" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Lucro potencial" icon="trend-up" accent="violet" :value="money($totals['potential'])" tone="positive" /></div>
</div>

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
</div>
@endsection

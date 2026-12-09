@extends('layouts.app')

@section('title', 'Termo de garantia · '.$sale->code)

@section('actions')
    <a href="{{ route('sales.show', $sale) }}" class="btn btn-cta btn-cta-light"><span class="btn-cta-icon"><x-icon name="arrow-left" width="16" height="16" /></span>Voltar à venda</a>
    @if ($sale->warranty)
        <a href="{{ route('warranty.pdf', $sale) }}" target="_blank" class="btn btn-cta"><span class="btn-cta-icon"><x-icon name="printer" width="16" height="16" /></span>Imprimir termo</a>
    @endif
@endsection

@section('content')
@if (request('imprimir'))
    <script>window.open(@json(route('warranty.pdf', $sale)), '_blank');</script>
@endif
@if (! $s['enabled'])
    <div class="alert alert-warning">O termo de garantia está desligado. Ligue em <a href="{{ route('settings.warranty') }}">Configurações › Termo de garantia</a> para o botão aparecer nas vendas.</div>
@endif

<form method="POST" action="{{ route('warranty.update', $sale) }}">
    @csrf @method('PUT')
    <div class="row g-3">
        <div class="col-xl-8">
            <section class="panel mb-3">
                <header class="form-section-head">
                    <span class="stat-icon accent-blue"><x-icon name="lock" width="18" height="18" /></span>
                    <div class="min-w-0">
                        <h2 class="panel-title">Dados {{ $sale->items->count() > 1 ? 'dos produtos' : 'do produto' }}</h2>
                        <p class="form-section-desc">O que você preencher aqui sai no termo. Pode deixar em branco o que não se aplica.</p>
                    </div>
                </header>
                <div class="panel-body">
                    @foreach ($sale->items as $item)
                        <fieldset class="warranty-item {{ $loop->last ? '' : 'mb-3 pb-3 border-bottom' }}">
                            <legend class="fs-6 fw-semibold mb-2">{{ $item->description }} <span class="text-muted-2 fw-normal small">· {{ money($item->total) }}</span></legend>
                            <div class="row g-2">
                                @foreach ($s['fields'] as $key => $label)
                                    <div class="col-sm-6 col-lg-4">
                                        <x-input name="items[{{ $item->id }}][{{ $key }}]" id="f-{{ $item->id }}-{{ $key }}" :label="$label" :value="old('items.'.$item->id.'.'.$key, $w['items'][$item->id][$key] ?? '')" maxlength="60" class="mb-0" />
                                    </div>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach
                </div>
            </section>
        </div>
        <div class="col-xl-4">
            <section class="panel mb-3">
                <div class="panel-body">
                    <x-input name="days" type="number" min="1" max="3650" label="Prazo da garantia (dias)" :value="$w['days']" required />
                    <dl class="small mb-3">
                        <dt class="text-muted-2 fw-normal">Cliente</dt><dd class="fw-semibold">{{ $sale->customerName() }}</dd>
                        <dt class="text-muted-2 fw-normal">Data da compra</dt><dd class="fw-semibold">{{ $sale->sale_date->format('d/m/Y') }}</dd>
                        <dt class="text-muted-2 fw-normal">Valor</dt><dd class="fw-semibold mb-0">{{ money($sale->total) }}</dd>
                    </dl>
                    @if ($sale->customer && ! $sale->customer->document)
                        <p class="small text-muted-2">O cliente está sem CPF no cadastro. O espaço fica em branco para preencher à mão.</p>
                    @endif
                    <button class="btn btn-cta w-100"><span class="btn-cta-icon"><x-icon name="printer" width="16" height="16" /></span>Salvar e imprimir termo</button>
                    <p class="small text-muted-2 mt-2 mb-0">Textos e modelo: <a href="{{ route('settings.warranty') }}">Configurações › Termo de garantia</a>.</p>
                </div>
            </section>
        </div>
    </div>
</form>
@endsection

@extends('layouts.app')

@section('title', 'Ferramentas de produtos')

@section('content')
@include('tools._tabs')
<div class="row g-3">
    <div class="col-xl-8">
        <section class="panel mb-3">
            <header class="form-section-head">
                <span class="stat-icon accent-{{ $auto ? 'green' : 'blue' }}"><x-icon name="barcode" width="18" height="18" /></span>
                <div class="min-w-0">
                    <h2 class="panel-title">Código de barras da loja</h2>
                    <p class="form-section-desc">Para produtos que não vêm com código (roupa, peça artesanal, produto a granel...). O Meu Cash cria um código único e a etiqueta já sai pronta para bipar no caixa.</p>
                </div>
            </header>
            <div class="panel-body">
                <form method="POST" action="{{ route('tools.barcodes.update') }}">
                    @csrf @method('PUT')
                    <input type="hidden" name="auto" value="0">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" name="auto" id="auto" value="1" @checked($auto) onchange="this.form.requestSubmit()">
                        <label class="form-check-label fw-semibold" for="auto">Gerar código sozinho ao cadastrar produto</label>
                    </div>
                    <p class="small text-muted-2 mt-1 mb-0">Só quando o campo "Código de barras" ficar em branco. Se o produto já tem código de fábrica, é só bipar ou digitar no cadastro.</p>
                    <noscript><button class="btn btn-light btn-sm mt-2">Salvar</button></noscript>
                </form>

                <div class="barcode-stats mt-3">
                    <div><strong>{{ $stats['total'] }}</strong><span>produtos</span></div>
                    <div><strong>{{ $stats['own'] }}</strong><span>com código da loja</span></div>
                    <div><strong>{{ $stats['other'] }}</strong><span>com código de fábrica</span></div>
                    <div @class(['is-alert' => $stats['missing'] > 0])><strong>{{ $stats['missing'] }}</strong><span>sem código</span></div>
                </div>
            </div>
        </section>

        <section class="panel">
            <header class="form-section-head">
                <span class="stat-icon accent-{{ $stats['missing'] ? 'amber' : 'green' }}"><x-icon name="{{ $stats['missing'] ? 'alert' : 'check' }}" width="18" height="18" /></span>
                <div class="min-w-0">
                    <h2 class="panel-title">{{ $stats['missing'] ? 'Produtos sem código' : 'Todos os produtos têm código' }}</h2>
                    <p class="form-section-desc">{{ $stats['missing'] ? 'Gere de uma vez para todos. Depois é só imprimir as etiquetas.' : 'Nada para fazer aqui.' }}</p>
                </div>
            </header>
            @if ($stats['missing'])
                <div class="panel-body">
                    <ul class="list-unstyled small mb-3">
                        @foreach ($withoutCode as $p)
                            <li class="py-1 border-bottom"><a href="{{ route('products.show', $p) }}">{{ $p->fullName() }}</a></li>
                        @endforeach
                        @if ($stats['missing'] > $withoutCode->count())
                            <li class="pt-1 text-muted-2">e mais {{ $stats['missing'] - $withoutCode->count() }}</li>
                        @endif
                    </ul>
                    <div class="d-flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('tools.barcodes.generate') }}">
                            @csrf
                            <button class="btn btn-cta"><span class="btn-cta-icon"><x-icon name="barcode" width="16" height="16" /></span>Gerar para {{ $stats['missing'] }} {{ $stats['missing'] === 1 ? 'produto' : 'produtos' }}</button>
                        </form>
                    </div>
                </div>
            @endif
        </section>
    </div>
    <div class="col-xl-4">
        <aside class="panel">
            <div class="panel-body small">
                <h2 class="panel-title mb-2">Como fica o código</h2>
                <div class="barcode-sample">
                    {!! $sampleSvg !!}
                    <div class="barcode-sample-num">{{ $sample }}</div>
                </div>
                <p class="mt-3 mb-2">São 13 números, no mesmo padrão dos códigos de supermercado (EAN-13). Começa com <strong>2</strong>, a faixa reservada para uso interno das lojas, então não bate com código de nenhum fabricante.</p>
                <p class="mb-0 text-muted-2">Cada produto tem o seu, inclusive cada tamanho e cor da grade. Na hora da venda, é só bipar.</p>
                <a href="{{ route('labels.index') }}" class="btn btn-light w-100 mt-3"><x-icon name="printer" width="16" height="16" /> Imprimir etiquetas</a>
            </div>
        </aside>
    </div>
</div>
@endsection

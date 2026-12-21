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
            <header class="missing-head">
                <div class="min-w-0">
                    <h2 class="panel-title mb-0">{{ $stats['missing'] ? 'Produtos sem código' : 'Todos os produtos têm código' }}</h2>
                    <p class="form-section-desc mb-0">{{ $stats['missing'] ? 'Gere um por um ou todos de uma vez. Depois é só imprimir as etiquetas.' : 'Tudo pronto para imprimir as etiquetas.' }}</p>
                </div>
                @if ($stats['missing'] > 1)
                    <form method="POST" action="{{ route('tools.barcodes.generate') }}" class="flex-shrink-0">
                        @csrf
                        <button class="btn btn-primary btn-sm"><x-icon name="barcode" width="15" height="15" /> Gerar para todos ({{ $stats['missing'] }})</button>
                    </form>
                @endif
            </header>
            @if ($stats['missing'])
                <ul class="missing-list">
                    @foreach ($withoutCode as $p)
                        @php $photo = $p->displayPhotoUrls()[0] ?? null; @endphp
                        <li>
                            @if ($photo)
                                <img src="{{ $photo }}" class="missing-thumb" alt="" loading="lazy">
                            @else
                                <span class="missing-thumb is-empty"><x-icon name="box" width="16" height="16" /></span>
                            @endif
                            <a href="{{ route('products.show', $p) }}" class="missing-info">
                                <span class="missing-name">{{ $p->baseName() }}</span>
                                <span class="missing-meta">
                                    @if ($p->size)<span class="chip">{{ $p->size }}</span>@endif
                                    @if ($p->color)<span class="chip">{{ $p->color }}</span>@endif
                                    <span>{{ money($p->sale_price) }} · {{ (int) $p->quantity }} em estoque</span>
                                </span>
                            </a>
                            <form method="POST" action="{{ route('products.barcode', $p) }}" class="flex-shrink-0">
                                @csrf
                                <button class="btn btn-light btn-sm" aria-label="Gerar código para {{ $p->fullName() }}">Gerar</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
                @if ($stats['missing'] > $withoutCode->count())
                    <p class="missing-more">e mais {{ $stats['missing'] - $withoutCode->count() }} {{ $stats['missing'] - $withoutCode->count() === 1 ? 'produto' : 'produtos' }} sem código</p>
                @endif
            @else
                <div class="missing-done"><span class="stat-icon accent-green"><x-icon name="check" width="18" height="18" /></span> Nenhum produto sem código de barras.</div>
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

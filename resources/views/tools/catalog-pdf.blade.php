@extends('layouts.app')

@section('title', 'Ferramentas de produtos')

@section('content')
@include('tools._tabs')
<div class="row g-3">
    <div class="col-xl-7">
        <form class="panel" data-catalog-pdf data-url="{{ route('tools.catalog-pdf.data') }}">
            <header class="form-section-head">
                <span class="stat-icon accent-green"><x-icon name="whatsapp" width="18" height="18" /></span>
                <div class="min-w-0">
                    <h2 class="panel-title">Catálogo em PDF</h2>
                    <p class="form-section-desc">Foto, nome e preço dos produtos com estoque, prontos para mandar no WhatsApp.</p>
                </div>
            </header>
            <div class="panel-body">
                @if ($total === 0)
                    <x-empty message="Nenhum produto com estoque e preço para entrar no catálogo." />
                @else
                    <div class="form-label">Categorias</div>
                    <div class="pdf-cats mb-3">
                        <label class="pdf-cat"><input type="checkbox" value="" data-cat-all checked><span>Todas <small>{{ $total }}</small></span></label>
                        @foreach ($categories as $category)
                            <label class="pdf-cat"><input type="checkbox" name="categories[]" value="{{ $category['id'] }}"><span>{{ $category['name'] }} <small>{{ $category['total'] }}</small></span></label>
                        @endforeach
                        @if ($withoutCategory)
                            <label class="pdf-cat"><input type="checkbox" name="categories[]" value="0"><span>Sem categoria <small>{{ $withoutCategory }}</small></span></label>
                        @endif
                    </div>

                    <x-input name="title" label="Título" value="Catálogo" maxlength="40" placeholder="Ex.: Promoção de dezembro" />

                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="pdf-price" name="price" checked>
                        <label class="form-check-label" for="pdf-price">Mostrar preço</label>
                    </div>
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="pdf-photo" name="photo_only">
                        <label class="form-check-label" for="pdf-photo">Só produtos com foto</label>
                    </div>
                    @if ($hasOnline)
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" role="switch" id="pdf-online" name="online_only">
                            <label class="form-check-label" for="pdf-online">Só os que estão na loja online</label>
                        </div>
                    @endif

                    <button type="submit" class="btn btn-cta mt-3" data-pdf-make><span class="btn-cta-icon"><x-icon name="download" width="16" height="16" /></span>Gerar PDF</button>
                @endif
            </div>
        </form>
    </div>
    <div class="col-xl-5">
        <section class="panel pdf-result" data-pdf-result hidden>
            <div class="panel-body">
                <div class="pdf-result-head">
                    <span class="pdf-file-icon">PDF</span>
                    <div class="min-w-0">
                        <div class="fw-bold text-truncate" data-pdf-name></div>
                        <div class="small text-muted-2" data-pdf-info></div>
                    </div>
                </div>
                <div class="d-grid gap-2 mt-3">
                    <button type="button" class="btn btn-success" data-pdf-share hidden><x-icon name="whatsapp" width="16" height="16" /> Enviar no WhatsApp</button>
                    <a class="btn btn-light" data-pdf-download><x-icon name="download" width="16" height="16" /> Baixar PDF</a>
                </div>
                <p class="small text-muted-2 mt-3 mb-0" data-pdf-tip hidden>No computador: baixe o PDF e arraste para a conversa no WhatsApp Web.</p>
            </div>
        </section>
        <div class="pdf-progress panel" data-pdf-progress hidden>
            <div class="panel-body">
                <div class="fw-semibold mb-2" data-pdf-step>Montando o catálogo…</div>
                <div class="progress" role="progressbar" aria-label="Progresso do catálogo"><div class="progress-bar" data-pdf-bar style="width: 0%"></div></div>
            </div>
        </div>
        @unless ($hasWhatsapp)
            <div class="alert alert-warning small mt-3 mb-0">O PDF sai sem o WhatsApp da loja. Coloque o número em Configurações › Integrações › Loja online.</div>
        @endunless
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/vendor/jspdf-4.2.1.umd.min.js') }}" defer></script>
<script src="{{ asset('js/catalog-pdf.js') }}?v=1" defer></script>
@endpush

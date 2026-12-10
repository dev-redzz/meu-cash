@extends('layouts.app')

@section('title', 'Configurações')

@section('content')
@include('settings._tabs')
<a href="{{ route('settings.integrations') }}" class="back-link d-inline-flex mb-3"><x-icon name="chevron-left" width="16" height="16" /> Integrações</a>
@php
    $url = route('catalog.show', $slug);
    $highlightsText = implode("\n", $s['highlights']);
@endphp
<div class="row g-3">
    <div class="col-lg-7">
        <form method="POST" action="{{ route('settings.catalog.update') }}" enctype="multipart/form-data">
            @csrf @method('PUT')

            <section class="panel mb-3">
                <header class="form-section-head">
                    <span class="stat-icon accent-{{ $s['enabled'] ? 'green' : 'blue' }}"><x-icon name="store" width="18" height="18" /></span>
                    <div class="min-w-0">
                        <h2 class="panel-title">Sua loja online</h2>
                        <p class="form-section-desc">Uma loja com seus produtos em estoque, fotos e preços. O cliente monta a sacola e o pedido chega pronto no seu WhatsApp.</p>
                    </div>
                </header>
                <div class="panel-body">
                    <div class="form-check form-switch mb-3">
                        <input type="hidden" name="enabled" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" name="enabled" id="enabled" value="1" @checked(old('enabled', $s['enabled'] ? '1' : '0') === '1')>
                        <label class="form-check-label fw-semibold" for="enabled">Loja publicada</label>
                    </div>

                    <label class="form-label" for="slug">Endereço da loja</label>
                    <div class="input-group mb-1">
                        <span class="input-group-text small" id="slug-prefix">{{ preg_replace('#^https?://#', '', rtrim(url('/loja'), '/')) }}/</span>
                        <input type="text" name="slug" id="slug" class="form-control @error('slug') is-invalid @enderror" value="{{ old('slug', $slug) }}" maxlength="60" required aria-describedby="slug-prefix slug-help">
                        @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-text mb-3" id="slug-help">Só letras, números e hífen. Ex.: boutique-da-ana</div>

                    <x-input name="whatsapp" label="WhatsApp que recebe os pedidos" :value="$s['whatsapp']" maxlength="20" placeholder="(99) 99999-9999" inputmode="tel" required />
                    <x-input name="intro" label="Frase da loja" :value="$s['intro']" maxlength="160" placeholder="Ex.: Moda feminina com entrega em toda a cidade" help="Aparece embaixo do nome da loja." />
                </div>
            </section>

            <section class="panel mb-3">
                <header class="form-section-head">
                    <span class="stat-icon accent-violet"><x-icon name="image" width="18" height="18" /></span>
                    <div class="min-w-0">
                        <h2 class="panel-title">Aparência</h2>
                        <p class="form-section-desc">A cor, a logo e a capa deixam a loja com a sua cara.</p>
                    </div>
                </header>
                <div class="panel-body">
                    <fieldset class="mb-3">
                        <legend class="form-label">Cor da loja</legend>
                        @php $current = old('color', $s['color']); $custom = ! array_key_exists($current, $colors); @endphp
                        <div class="color-picks" data-color-picks>
                            @foreach ($colors as $hex => $name)
                                <label class="color-pick" title="{{ $name }}">
                                    <input type="radio" name="color_choice" value="{{ $hex }}" @checked($current === $hex)>
                                    <span style="background: {{ $hex }}"></span>
                                    <span class="visually-hidden">{{ $name }}</span>
                                </label>
                            @endforeach
                            <label class="color-pick color-pick-custom" title="Outra cor">
                                <input type="radio" name="color_choice" value="custom" @checked($custom)>
                                <input type="color" value="{{ $current }}" data-color-custom aria-label="Escolher outra cor">
                                <span class="visually-hidden">Outra cor</span>
                            </label>
                        </div>
                        <input type="hidden" name="color" value="{{ $current }}" data-color-value>
                        @error('color')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </fieldset>

                    <div class="row gx-3">
                        @foreach (['logo' => ['Logo', 'Quadrada, até 2 MB. Sem logo, aparece a primeira letra do nome.'], 'cover' => ['Foto de capa', 'Deitada (ex.: 1600 × 600), até 4 MB. Uma foto da vitrine ou da coleção.']] as $field => [$label, $help])
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                                @if ($s[$field])
                                    <div class="catalog-thumb {{ $field === 'cover' ? 'is-cover' : '' }}">
                                        <img src="{{ route('catalog.image', [$slug, $field === 'logo' ? 'logo' : 'capa']) }}?v={{ substr(md5($s[$field]), 0, 8) }}" alt="{{ $label }} atual">
                                    </div>
                                @endif
                                <input type="file" name="{{ $field }}" id="{{ $field }}" class="form-control @error($field) is-invalid @enderror" accept=".jpg,.jpeg,.png,.webp" aria-describedby="{{ $field }}-help">
                                @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text" id="{{ $field }}-help">{{ $help }}</div>
                                @if ($s[$field])
                                    <div class="form-check mt-1">
                                        <input class="form-check-input" type="checkbox" name="remove_{{ $field }}" value="1" id="remove_{{ $field }}">
                                        <label class="form-check-label small" for="remove_{{ $field }}">Remover {{ mb_strtolower($label) }}</label>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            <section class="panel mb-3">
                <header class="form-section-head">
                    <span class="stat-icon accent-amber"><x-icon name="info" width="18" height="18" /></span>
                    <div class="min-w-0">
                        <h2 class="panel-title">Informações da loja</h2>
                        <p class="form-section-desc">Tudo opcional. O que você preencher aparece para o cliente.</p>
                    </div>
                </header>
                <div class="panel-body">
                    <x-textarea name="highlights" label="Destaques (um por linha, até 3)" :value="$highlightsText" rows="3" maxlength="240" placeholder="Entrega em toda a cidade&#10;Parcelamos no crediário&#10;Troca em até 7 dias" help="Aparecem em destaque no topo da loja." />
                    <div class="row gx-3">
                        <div class="col-md-6"><x-input name="instagram" label="Instagram" :value="$s['instagram'] ? '@'.$s['instagram'] : ''" maxlength="40" placeholder="@sualoja" /></div>
                        <div class="col-md-6"><x-input name="hours" label="Horário de atendimento" :value="$s['hours']" maxlength="120" placeholder="Seg a sáb, 8h às 18h" /></div>
                        <div class="col-12"><x-input name="address" label="Endereço" :value="$s['address']" maxlength="160" placeholder="Rua, número, bairro, cidade" /></div>
                    </div>
                </div>
            </section>

            <section class="panel mb-3">
                <header class="form-section-head">
                    <span class="stat-icon accent-green"><x-icon name="bag" width="18" height="18" /></span>
                    <div class="min-w-0">
                        <h2 class="panel-title">Pedido</h2>
                        <p class="form-section-desc">O que o cliente escolhe antes de enviar o pedido.</p>
                    </div>
                </header>
                <div class="panel-body">
                    <fieldset class="mb-3">
                        <legend class="form-label">Formas de pagamento que você aceita</legend>
                        @php $chosen = old('payments', $s['payments']); @endphp
                        <div class="d-flex flex-wrap gap-3">
                            @foreach ($paymentOptions as $value => $label)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="payments[]" value="{{ $value }}" id="pay_{{ $value }}" @checked(in_array($value, $chosen, true))>
                                    <label class="form-check-label" for="pay_{{ $value }}">{{ $label }}</label>
                                </div>
                            @endforeach
                        </div>
                    </fieldset>
                    <div class="form-check form-switch mb-2">
                        <input type="hidden" name="delivery" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" name="delivery" id="delivery" value="1" @checked(old('delivery', $s['delivery'] ? '1' : '0') === '1')>
                        <label class="form-check-label" for="delivery">Faço entrega (o cliente informa o endereço)</label>
                    </div>
                    <div class="form-check form-switch">
                        <input type="hidden" name="show_stock" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" name="show_stock" id="show_stock" value="1" @checked(old('show_stock', $s['show_stock'] ? '1' : '0') === '1')>
                        <label class="form-check-label" for="show_stock">Mostrar quantas unidades tem de cada produto</label>
                    </div>
                </div>
            </section>

            <button class="btn btn-cta"><span class="btn-cta-icon"><x-icon name="check" width="16" height="16" /></span>Salvar loja</button>
        </form>
    </div>

    <div class="col-lg-5">
        <section class="panel">
            <div class="panel-header"><h2 class="panel-title">Divulgar</h2></div>
            <div class="panel-body">
                @if ($s['enabled'] && $s['slug'])
                    <div class="catalog-link">
                        <label class="visually-hidden" for="catalog-url">Link da loja</label>
                        <input type="text" class="form-control" value="{{ $url }}" readonly id="catalog-url">
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <button type="button" class="btn btn-sm btn-primary" data-copy="#catalog-url"><x-icon name="copy" width="14" height="14" /> Copiar link</button>
                            <a href="{{ $url }}" target="_blank" rel="noopener" class="btn btn-sm btn-light"><x-icon name="external" width="14" height="14" /> Abrir</a>
                            <a href="https://wa.me/?text={{ rawurlencode('Confira nossos produtos: '.$url) }}" target="_blank" rel="noopener" class="btn btn-sm btn-light"><x-icon name="whatsapp" width="14" height="14" /> Mandar no WhatsApp</a>
                        </div>
                    </div>
                    <p class="small text-muted-2 mt-3 mb-0">Coloque o link na bio do Instagram e no status do WhatsApp. Cada produto também tem o próprio link: abra o produto na loja e toque em <strong>Compartilhar</strong>.</p>
                @else
                    <p class="small text-muted-2 mb-0">Publique a loja e salve para gerar o link.</p>
                @endif
            </div>
        </section>
        <section class="panel mt-3">
            <div class="panel-header"><h2 class="panel-title">O que aparece</h2></div>
            <div class="panel-body">
                <ul class="howto mb-0">
                    <li><strong>{{ $count }}</strong> produto(s) em estoque com preço.</li>
                    @if ($withoutPhoto)<li><strong>{{ $withoutPhoto }}</strong> sem foto. Produtos com foto vendem mais.</li>@endif
                    @if ($withoutDescription)<li><strong>{{ $withoutDescription }}</strong> sem descrição para o cliente (tecido, medidas, detalhes).</li>@endif
                    @if ($hidden)<li><strong>{{ $hidden }}</strong> escondido(s) do catálogo.</li>@endif
                    <li>Produto esgotado sai do catálogo sozinho. Para esconder um produto, desmarque <strong>Mostrar no catálogo online</strong> no cadastro dele.</li>
                    <li>O custo, o lucro e as observações do produto nunca aparecem.</li>
                </ul>
            </div>
        </section>
    </div>
</div>
<script>
(function () {
    var picks = document.querySelector('[data-color-picks]');
    if (!picks) return;
    var value = document.querySelector('[data-color-value]');
    var custom = picks.querySelector('[data-color-custom]');
    picks.addEventListener('change', function (e) {
        if (e.target.name === 'color_choice') value.value = e.target.value === 'custom' ? custom.value : e.target.value;
    });
    custom.addEventListener('input', function () {
        picks.querySelector('input[value="custom"]').checked = true;
        value.value = custom.value;
    });
})();
document.querySelectorAll('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var input = document.querySelector(btn.getAttribute('data-copy'));
        var done = function () { var t = btn.innerHTML; btn.textContent = 'Link copiado!'; setTimeout(function () { btn.innerHTML = t; }, 2000); };
        if (navigator.clipboard) navigator.clipboard.writeText(input.value).then(done, function () { input.select(); document.execCommand('copy'); done(); });
        else { input.select(); document.execCommand('copy'); done(); }
    });
});
</script>
@endsection

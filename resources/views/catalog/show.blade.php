<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $meta['title'] }}</title>
    <meta name="description" content="{{ $meta['description'] }}">
    <meta property="og:type" content="{{ $shared ? 'product' : 'website' }}">
    <meta property="og:site_name" content="{{ $company->name }}">
    <meta property="og:title" content="{{ $meta['title'] }}">
    <meta property="og:description" content="{{ $meta['description'] }}">
    <meta property="og:url" content="{{ route('catalog.show', $slug) }}{{ $shared ? '?p='.$shared['id'] : '' }}">
    @if ($meta['image'])<meta property="og:image" content="{{ $meta['image'] }}">@endif
    <meta name="twitter:card" content="{{ $meta['image'] ? 'summary_large_image' : 'summary' }}">
    <link rel="canonical" href="{{ route('catalog.show', $slug) }}">
    <meta name="theme-color" content="{{ $settings['color'] }}">
    <meta name="color-scheme" content="light">
    <link rel="icon" href="{{ $logo ?: asset('img/logo-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('css/catalog.css') }}?v=7" rel="stylesheet">
    <style>:root { --accent: {{ $settings['color'] }}; --on-accent: {{ $settings['on_color'] }}; }</style>
</head>
<body>
<a class="shop-skip" href="#produtos">Pular para os produtos</a>

@if ($settings['highlights'])
    <aside class="shop-strip" aria-label="Destaques da loja">
        <ul class="shop-wrap">
            @foreach ($settings['highlights'] as $highlight)<li>{{ $highlight }}</li>@endforeach
        </ul>
    </aside>
@endif

<header class="shop-top">
    <div class="shop-wrap shop-top-in">
        <a class="shop-brand" href="{{ route('catalog.show', $slug) }}">
            @if ($logo)
                <img class="shop-logo" src="{{ $logo }}" alt="" width="40" height="40">
            @else
                <span class="shop-logo shop-logo-letter" aria-hidden="true">{{ mb_strtoupper(mb_substr($company->name, 0, 1)) }}</span>
            @endif
            <span class="shop-brand-name">{{ $company->name }}</span>
        </a>

        <form class="shop-search" role="search" data-shop-search-form>
            <label class="shop-sr" for="shop-q">Buscar na loja</label>
            <x-icon name="search" width="18" height="18" />
            <input type="search" id="shop-q" placeholder="O que você procura?" autocomplete="off" enterkeyhint="search" data-shop-search>
        </form>

        <div class="shop-top-actions">
            @if ($whatsapp)
                <a class="shop-top-link" href="https://wa.me/{{ $whatsapp }}?text={{ rawurlencode('Olá! Vi a loja '.$company->name.' e queria tirar uma dúvida.') }}" target="_blank" rel="noopener">
                    <x-icon name="whatsapp" width="20" height="20" /><span>Fale conosco</span>
                </a>
            @endif
            <button type="button" class="shop-bag-btn" data-shop-open aria-haspopup="dialog">
                <x-icon name="bag" width="22" height="22" />
                <span class="shop-sr">Abrir sacola</span>
                <span class="shop-bag-count" data-shop-count hidden>0</span>
            </button>
        </div>
    </div>
</header>

<section class="shop-hero {{ $cover ? 'has-cover' : '' }}" aria-label="Sobre a loja">
    @if ($cover)<img class="shop-hero-img" src="{{ $cover }}" alt="" fetchpriority="high">@endif
    <div class="shop-wrap shop-hero-in">
        <h1 class="shop-hero-title">{{ $company->name }}</h1>
        @if ($settings['intro'])<p class="shop-hero-text">{{ $settings['intro'] }}</p>@endif
        @if ($settings['address'] || $settings['hours'] || $settings['instagram'])
            <ul class="shop-hero-meta">
                @if ($settings['address'])<li><x-icon name="map-pin" width="16" height="16" />{{ $settings['address'] }}</li>@endif
                @if ($settings['hours'])<li><x-icon name="clock" width="16" height="16" />{{ $settings['hours'] }}</li>@endif
                @if ($settings['instagram'])<li><x-icon name="instagram" width="16" height="16" /><a href="https://instagram.com/{{ $settings['instagram'] }}" target="_blank" rel="noopener">{{ '@'.$settings['instagram'] }}</a></li>@endif
            </ul>
        @endif
    </div>
</section>

<main id="produtos" class="shop-wrap shop-main" tabindex="-1" data-shop>
    @php $hasCats = $categories->count() > 1; @endphp
    <div @class(['shop-layout', 'has-side' => $hasCats])>
    @if ($hasCats)
        {{-- Computador: lista de categorias fixa ao lado, com a quantidade de cada uma. --}}
        <aside class="shop-side" aria-label="Categorias">
            <p class="shop-side-title">Categorias</p>
            <ul class="shop-side-list">
                <li><button type="button" class="shop-side-item is-active" data-shop-cat="" aria-pressed="true"><span>Tudo</span><span class="shop-side-n">{{ $products->count() }}</span></button></li>
                @foreach ($categories as $category => $count)
                    <li><button type="button" class="shop-side-item" data-shop-cat="{{ $category }}" aria-pressed="false"><span>{{ $category }}</span><span class="shop-side-n">{{ $count }}</span></button></li>
                @endforeach
            </ul>
        </aside>
    @endif

    <div class="shop-content">
    @if ($hasCats)
        {{-- Celular: as mesmas categorias em botões que deslizam para o lado. --}}
        <nav class="shop-cats" aria-label="Categorias">
            <button type="button" class="shop-cat is-active" data-shop-cat="" aria-pressed="true">Tudo <span>{{ $products->count() }}</span></button>
            @foreach ($categories as $category => $count)
                <button type="button" class="shop-cat" data-shop-cat="{{ $category }}" aria-pressed="false">{{ $category }} <span>{{ $count }}</span></button>
            @endforeach
        </nav>
    @endif

    @php $hasFeatured = $products->contains(fn ($p) => $p['featured']); @endphp
    <div class="shop-toolbar">
        <h2 class="shop-toolbar-count" data-shop-total aria-live="polite"><strong>{{ $products->count() }}</strong> {{ $products->count() === 1 ? 'produto' : 'produtos' }}</h2>
        <label class="shop-sort">
            <span>Ordenar por</span>
            <select data-shop-sort>
                @if ($hasFeatured)<option value="featured">Destaques primeiro</option>@endif
                <option value="new">Novidades</option>
                <option value="low">Menor preço</option>
                <option value="high">Maior preço</option>
                <option value="az">Nome (A a Z)</option>
            </select>
        </label>
    </div>

    <ul class="shop-grid" data-shop-grid>
        @foreach ($products as $index => $p)
            @php
                $url = route('catalog.show', $slug).'?p='.$p['id'];
                $low = $p['stock'] <= 2;
            @endphp
            <li class="shop-card" data-id="{{ $p['id'] }}" data-order="{{ $index }}" data-featured="{{ $p['featured'] ? 1 : 0 }}" data-price="{{ $p['price'] }}" data-cat="{{ $p['category'] }}" data-search="{{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($p['name'].' '.$p['brand'].' '.$p['category'].' '.$p['code'].' '.implode(' ', $p['colors']).' '.implode(' ', $p['sizes']))) }}">
                <a class="shop-card-media" href="{{ $url }}" data-shop-detail="{{ $p['id'] }}" tabindex="-1" aria-hidden="true">
                    @if ($p['photos'])
                        {{-- Fundo desfocado com a própria foto: a foto aparece inteira, sem cortar, e sem faixas vazias. --}}
                        <span class="shop-card-blur" style="background-image: url('{{ $p['photos'][0] }}')"></span>
                        <img src="{{ $p['photos'][0] }}" alt="" loading="{{ $index < 4 ? 'eager' : 'lazy' }}" decoding="async" width="600" height="600">
                    @else
                        <span class="shop-noimg">{{ mb_strtoupper(mb_substr($p['name'], 0, 1)) }}</span>
                    @endif
                    @if ($p['featured'])
                        <span class="shop-badge is-featured">Destaque</span>
                    @elseif ($p['new'])
                        <span class="shop-badge">Novo</span>
                    @endif
                </a>
                <div class="shop-card-body">
                    <h3 class="shop-card-name"><a href="{{ $url }}" data-shop-detail="{{ $p['id'] }}">{{ $p['name'] }}</a></h3>
                    @if ($p['variants'])
                        @php
                            $inStockSizes = collect($p['variants'])->where('stock', '>', 0)->pluck('size')->filter()->map(fn ($v) => mb_strtolower($v))->unique()->all();
                            $colorCount = count($p['colors']);
                        @endphp
                        <p class="shop-card-sizes">
                            @if ($p['sizes'])
                                <span class="shop-sr">Tamanhos:</span>
                                @foreach ($p['sizes'] as $size)
                                    @php $has = in_array(mb_strtolower($size), $inStockSizes, true); @endphp
                                    <span @class(['shop-size-mini', 'is-out' => ! $has])>{{ $size }}@unless ($has)<span class="shop-sr"> (esgotado)</span>@endunless</span>
                                @endforeach
                            @endif
                            @if ($colorCount > 1)<span class="shop-colors-count">{{ $colorCount }} cores</span>@endif
                        </p>
                    @endif
                    <p @class(['shop-card-status', 'is-low' => $low])>
                        @if ($p['stock'] === 1) Última unidade
                        @elseif ($low) Últimas unidades
                        @elseif ($settings['show_stock']) {{ $p['stock'] }} em estoque
                        @else Em estoque
                        @endif
                    </p>
                    <div class="shop-card-foot">
                        <p class="shop-card-price">@if ($p['max_price'] > $p['price'])<span class="shop-from">a partir de</span>@endif{{ money($p['price']) }}</p>
                        <button type="button" class="shop-quick" @if ($p['variants']) data-shop-detail="{{ $p['id'] }}" data-shop-choose aria-label="Escolher tamanho de {{ $p['name'] }}" @else data-shop-add="{{ $p['id'] }}" aria-label="Adicionar {{ $p['name'] }} à sacola" @endif>
                            <x-icon name="plus" width="20" height="20" />
                        </button>
                    </div>
                </div>
            </li>
        @endforeach
    </ul>

    <div class="shop-empty" data-shop-empty @if ($products->isNotEmpty()) hidden @endif>
        <p class="shop-empty-title">{{ $products->isEmpty() ? 'Em breve, novidades por aqui.' : 'Nenhum produto encontrado.' }}</p>
        <p>{{ $products->isEmpty() ? 'A loja ainda está cadastrando os produtos.' : 'Tente outra palavra ou veja todas as categorias.' }}</p>
        @if ($products->isNotEmpty())<button type="button" class="shop-btn shop-btn-outline" data-shop-reset>Ver todos os produtos</button>@endif
    </div>

    </div>
    </div>

    <section class="shop-how" aria-labelledby="shop-how-title">
        <h2 id="shop-how-title">Como comprar</h2>
        <ol>
            <li><span>1</span><div><strong>Escolha</strong><p>Coloque na sacola o que você gostou.</p></div></li>
            <li><span>2</span><div><strong>Envie o pedido</strong><p>Ele chega pronto no WhatsApp da loja.</p></div></li>
            <li><span>3</span><div><strong>Combine com a loja</strong><p>Pagamento{{ $settings['delivery'] ? ', entrega ou retirada' : ' e retirada' }} direto com a gente.</p></div></li>
        </ol>
    </section>
</main>

<footer class="shop-footer">
    <div class="shop-wrap shop-footer-in">
        <div>
            <p class="shop-footer-name">{{ $company->name }}</p>
            @if ($settings['intro'])<p>{{ $settings['intro'] }}</p>@endif
        </div>
        @if ($whatsapp || $settings['instagram'] || $settings['hours'])
            <div>
                <p class="shop-footer-title">Atendimento</p>
                <ul>
                    @if ($whatsapp)<li><a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener"><x-icon name="whatsapp" width="16" height="16" />WhatsApp</a></li>@endif
                    @if ($settings['instagram'])<li><a href="https://instagram.com/{{ $settings['instagram'] }}" target="_blank" rel="noopener"><x-icon name="instagram" width="16" height="16" />{{ '@'.$settings['instagram'] }}</a></li>@endif
                    @if ($settings['hours'])<li><x-icon name="clock" width="16" height="16" />{{ $settings['hours'] }}</li>@endif
                </ul>
            </div>
        @endif
        @if ($settings['address'] || $paymentLabels)
            <div>
                @if ($settings['address'])
                    <p class="shop-footer-title">Onde estamos</p>
                    <p>{{ $settings['address'] }}</p>
                @endif
                @if ($paymentLabels)
                    <p class="shop-footer-title {{ $settings['address'] ? 'mt' : '' }}">Pagamento</p>
                    <p>{{ implode(' · ', $paymentLabels) }}</p>
                @endif
            </div>
        @endif
    </div>
    <div class="shop-wrap shop-footer-base">
        <span>© {{ date('Y') }} {{ $company->name }}</span>
        <a href="{{ route('home') }}" target="_blank" rel="noopener">Loja criada com Meu Cash</a>
    </div>
</footer>

{{-- Barra da sacola no celular --}}
<div class="shop-bar" data-shop-bar hidden>
    <button type="button" class="shop-btn shop-btn-accent" data-shop-open aria-haspopup="dialog">
        <span class="shop-bar-count" data-shop-count>0</span>
        <span>Ver sacola</span>
        <strong data-shop-sum>R$ 0,00</strong>
    </button>
</div>

{{-- Sacola --}}
<dialog class="shop-dialog shop-drawer" data-shop-cart aria-labelledby="shop-cart-title">
    <div class="shop-dialog-head">
        <h2 id="shop-cart-title">Sua sacola</h2>
        <button type="button" class="shop-x" data-shop-close aria-label="Fechar sacola"><x-icon name="x" width="20" height="20" /></button>
    </div>
    <div class="shop-dialog-body">
        <ul class="shop-lines" data-shop-lines></ul>
        <div class="shop-cart-empty" data-shop-cart-empty>
            <x-icon name="bag" width="34" height="34" />
            <p>Sua sacola está vazia.</p>
            <button type="button" class="shop-btn shop-btn-outline" data-shop-close>Ver produtos</button>
        </div>

        <form class="shop-checkout" data-shop-checkout novalidate>
            <div class="shop-field">
                <label for="shop-name">Seu nome</label>
                <input type="text" id="shop-name" maxlength="60" autocomplete="name" placeholder="Para a loja saber quem é">
            </div>
            <div class="shop-field">
                <label for="shop-phone">Seu WhatsApp <span class="shop-optional">(opcional)</span></label>
                <input type="tel" id="shop-phone" maxlength="20" autocomplete="tel" inputmode="tel" placeholder="(99) 99999-9999">
            </div>
            @if ($settings['delivery'])
                <fieldset class="shop-field">
                    <legend>Como quer receber?</legend>
                    <div class="shop-choices">
                        <label><input type="radio" name="shop-receive" value="Retirar na loja" checked><span>Retirar na loja</span></label>
                        <label><input type="radio" name="shop-receive" value="Entrega"><span>Entrega</span></label>
                    </div>
                </fieldset>
                <div class="shop-field" data-shop-address hidden>
                    <label for="shop-address">Endereço de entrega</label>
                    <textarea id="shop-address" rows="2" maxlength="200" autocomplete="street-address" placeholder="Rua, número, bairro e ponto de referência"></textarea>
                </div>
            @endif
            @if ($paymentLabels)
                <div class="shop-field">
                    <label for="shop-pay">Forma de pagamento</label>
                    <select id="shop-pay">
                        <option value="">A combinar</option>
                        @foreach ($paymentLabels as $label)<option>{{ $label }}</option>@endforeach
                    </select>
                </div>
            @endif
            <div class="shop-field">
                <label for="shop-note">Observação <span>(opcional)</span></label>
                <input type="text" id="shop-note" maxlength="200" placeholder="Horário, ponto de referência...">
            </div>
        </form>
    </div>
    <div class="shop-dialog-foot" data-shop-cart-foot>
        <div class="shop-total"><span>Total</span><strong data-shop-sum>R$ 0,00</strong></div>
        <button type="button" class="shop-btn shop-btn-wa" data-shop-send @disabled(! $whatsapp)><x-icon name="whatsapp" width="20" height="20" />Enviar pedido pelo WhatsApp</button>
        <p class="shop-fine">{{ $whatsapp ? 'Você confere a mensagem antes de enviar. O pagamento é combinado direto com a loja.' : 'A loja ainda não informou o WhatsApp.' }}</p>
    </div>
</dialog>

{{-- Produto --}}
<dialog class="shop-dialog shop-product" data-shop-product aria-labelledby="shop-product-title">
    <button type="button" class="shop-x shop-product-x" data-shop-close aria-label="Fechar produto"><x-icon name="x" width="20" height="20" /></button>
    <div class="shop-product-in" data-shop-product-body></div>
</dialog>

<div class="shop-toast" role="status" aria-live="polite" data-shop-toast></div>

<script type="application/json" id="shop-data">{!! json_encode([
    'store' => $company->name,
    'url' => route('catalog.show', $slug),
    'whatsapp' => $whatsapp,
    'orderUrl' => route('catalog.order', $slug),
    'csrf' => csrf_token(),
    'key' => 'mc-loja-'.$slug,
    'showStock' => $settings['show_stock'],
    'payments' => array_values($paymentLabels),
    'delivery' => $settings['delivery'],
    'open' => $shared ? (int) request()->query('p') : null,
    'products' => $products,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
<script src="{{ asset('js/catalog.js') }}?v=7" defer></script>
</body>
</html>

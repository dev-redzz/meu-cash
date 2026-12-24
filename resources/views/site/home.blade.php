@extends('layouts.site')

@section('title', 'Meu Cash · Vendas, estoque e parcelas da sua loja em um só lugar')

@php
    $features = [
        ['cart', 'blue', 'Vendas, crediário e trocas', 'Registre a venda em segundos, com entrada e parcelas. Trocou o produto? O estoque e as parcelas se ajustam sozinhos.'],
        ['receipt', 'violet', 'Nota fiscal (NFC-e)', 'Emita a nota da venda com um toque, direto para a SEFAZ, sem abrir outro sistema. O cupom sai pronto para imprimir.'],
        ['pix', 'green', 'Pix nas parcelas', 'O cliente paga a parcela por Pix na área dele e a baixa entra sozinha no Meu Cash, sem você conferir extrato.'],
        ['barcode', 'amber', 'Estoque e etiquetas', 'Lucro de cada produto, aviso de reposição, inventário pelo leitor e etiquetas com preço e código de barras.'],
        ['users', 'rose', 'Clientes e cobrança', 'Histórico de compras de cada cliente e lembrete de parcela pronto para enviar no WhatsApp.'],
        ['wallet', 'slate', 'Caixa do dia', 'Abertura, sangria, reforço e fechamento com conferência. As taxas da maquininha já entram na conta do lucro.'],
        ['chart', 'blue', 'Relatórios, metas e comissões', 'Faturamento, lucro, mais vendidos, meta do mês e a comissão de cada vendedor calculada sozinha.'],
        ['store', 'violet', 'Catálogo online', 'Um link com suas peças, fotos e preços. O cliente escolhe e o pedido chega no seu WhatsApp.'],
    ];
    $extras = ['Orçamentos', 'Termo de garantia', 'Preço sugerido', 'Aprovação de desconto', 'Equipe com permissões', 'Importar planilha', 'Vendas sem internet', 'Modo escuro', 'Área do cliente', 'Backup diário'];
    $shots = [
        ['painel', 'Painel', 'Quanto vendeu, quanto lucrou e quanto tem para receber, assim que você entra.'],
        ['vendas', 'Vendas', 'Cada venda com cliente, forma de pagamento e situação, com busca e filtros.'],
        ['financeiro', 'Financeiro', 'Saldo, entradas, saídas, taxas do cartão e quem está atrasado.'],
    ];
    // Lojas que usam o Meu Cash (com autorização de cada uma). Logo em public/img/clientes/{arquivo}.webp e .jpg.
    $clients = [
        ['Upstore', 'upstore'],
        ['Palhano Imports', 'palhano-imports'],
    ];
    $faq = [
        ['O que quer dizer versão beta?', 'Que o sistema já está pronto para o dia a dia da loja e segue recebendo melhorias toda semana. Durante o beta o uso é grátis, e dentro do sistema tem o botão Enviar sugestão para você contar o que falta.'],
        ['Quanto custa?', 'Durante a versão beta, nada. Você cria a conta e usa todos os recursos de graça.'],
        ['Preciso instalar alguma coisa?', 'Não. O Meu Cash funciona no navegador do celular, do tablet ou do computador. Se quiser, instale como aplicativo direto pelo navegador: ele ganha ícone na tela e abre em tela cheia.'],
        ['Emite nota fiscal?', 'Sim, a NFC-e (nota do consumidor). Você configura uma vez com o certificado digital A1 da loja e o código CSC da SEFAZ, e depois emite a nota de cada venda com um toque.'],
        ['Meus funcionários podem usar?', 'Sim. O administrador convida a equipe pelo e-mail. Cada pessoa tem seu próprio acesso, e funcionários não veem o financeiro nem excluem registros.'],
        ['Os dados da minha loja ficam separados?', 'Sim. Cada empresa só enxerga os próprios dados. O sistema separa as informações automaticamente em todas as telas, relatórios e exportações.'],
        ['Como o meu cliente acompanha as parcelas?', 'Cada cliente recebe um código de acesso, que sai no comprovante. Na área do cliente ele vê as compras, as parcelas e baixa o comprovante, sem ver nada de outros clientes.'],
        ['Consigo levar meus dados embora?', 'Sim. Em Configurações você exporta clientes, produtos, vendas, parcelas e caixa em planilhas quando quiser.'],
        ['Funciona com leitor de código de barras?', 'Funciona. Na tela de venda, é só bipar o produto com um leitor USB comum. Também dá para digitar o código ou usar a câmera do celular.'],
    ];
@endphp

@section('content')
<section class="hero">
    <div class="site-container hero-grid">
        <div class="hero-copy">
            <span class="eyebrow"><span class="eyebrow-dot"></span> Versão beta aberta · use grátis</span>
            <h1>Tudo o que você&nbsp;vende, <span class="text-gradient">sob&nbsp;seu&nbsp;controle.</span></h1>
            <p class="hero-lead">O Meu Cash reúne vendas, estoque, clientes, parcelas e caixa em um só lugar. Você sabe na hora quanto vendeu, quanto lucrou e quem está devendo.</p>
            <div class="hero-actions">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-cta btn-cta-lg"><span class="btn-cta-icon"><x-icon name="home" width="18" height="18" /></span>Abrir o painel</a>
                @else
                    <a href="{{ route('register') }}" class="btn btn-cta btn-cta-lg"><span class="btn-cta-icon"><x-icon name="chevron-right" width="18" height="18" /></span>Criar minha conta</a>
                    <a href="#recursos" class="btn btn-cta btn-cta-light btn-cta-lg"><span class="btn-cta-icon"><x-icon name="eye" width="18" height="18" /></span>Ver recursos</a>
                @endauth
            </div>
            <ul class="hero-checks">
                <li><x-icon name="check" width="16" height="16" /> Funciona no celular e no computador</li>
                <li><x-icon name="check" width="16" height="16" /> Emite nota fiscal (NFC-e)</li>
                <li><x-icon name="check" width="16" height="16" /> Seus dados separados e protegidos</li>
            </ul>
        </div>

        <div class="hero-visual" aria-hidden="true">
            <div class="mock-window">
                <div class="mock-bar"><span></span><span></span><span></span><div class="mock-url">meucash · painel</div></div>
                <div class="mock-body">
                    <div class="mock-stats">
                        <div class="mock-stat"><small>Vendas do mês</small><strong>R$ 18.420</strong><em class="up">+12,4%</em></div>
                        <div class="mock-stat"><small>Lucro</small><strong>R$ 6.135</strong><em class="up">+8,1%</em></div>
                        <div class="mock-stat"><small>A receber</small><strong>R$ 4.980</strong><em>23 parcelas</em></div>
                    </div>
                    <div class="mock-chart">
                        <div class="mock-chart-head"><span>Vendas por dia</span><span class="mock-pill">Este mês</span></div>
                        <div class="mock-bars">
                            @foreach ([38, 52, 30, 66, 48, 74, 58, 82, 61, 90, 70, 96] as $h)
                                <span style="height: {{ $h }}%"></span>
                            @endforeach
                        </div>
                    </div>
                    <div class="mock-list">
                        <div><span class="mock-avatar">AP</span><span><b>Ana Paula</b><small>Parcela 2/5 · vence hoje</small></span><strong>R$ 320,00</strong></div>
                        <div><span class="mock-avatar is-green">JC</span><span><b>João Carlos</b><small>Pago no Pix</small></span><strong class="ok">R$ 450,00</strong></div>
                    </div>
                </div>
            </div>
            <div class="float-card float-card-a">
                <span class="stat-icon accent-green"><x-icon name="check" width="16" height="16" /></span>
                <span><b>Venda V00128 registrada</b><small>iPhone 13 · 3x de R$ 1.066</small></span>
            </div>
            <div class="float-card float-card-b">
                <span class="stat-icon accent-amber"><x-icon name="bell" width="16" height="16" /></span>
                <span><b>3 parcelas vencem hoje</b><small>Lembrete pronto no WhatsApp</small></span>
            </div>
        </div>
    </div>
</section>

@if ($clients)
{{-- Faixa com as lojas passando para o lado, cada uma uma vez só. --}}
<section class="site-clients" aria-labelledby="clientes-titulo">
    <h2 id="clientes-titulo" class="clients-title">Lojas que usam o <span>Meu Cash</span></h2>
    <div class="clients-marquee">
        <ul class="clients-track">
            @foreach ($clients as [$name, $file])
                <li>
                    <picture>
                        <source srcset="{{ asset('img/clientes/'.$file.'.webp') }}" type="image/webp">
                        <img src="{{ asset('img/clientes/'.$file.'.jpg') }}" alt="{{ $name }}" title="{{ $name }}" width="72" height="72" loading="lazy" decoding="async">
                    </picture>
                </li>
            @endforeach
        </ul>
    </div>
</section>
@endif

<section class="site-section" id="recursos">
    <div class="site-container">
        <div class="section-head" data-reveal>
            <span class="eyebrow">Recursos</span>
            <h2>Tudo o que a sua loja precisa no dia a dia</h2>
            <p>Feito para lojas de celulares, acessórios, roupas, calçados e variedades. O que você usa para vender, cobrar e controlar já vem pronto.</p>
        </div>
        <div class="feature-grid">
            @foreach ($features as [$icon, $accent, $title, $text])
                <article class="feature-card" data-reveal>
                    <span class="stat-icon accent-{{ $accent }}"><x-icon :name="$icon" width="20" height="20" /></span>
                    <h3>{{ $title }}</h3>
                    <p>{{ $text }}</p>
                </article>
            @endforeach
        </div>
        <div class="extras" data-reveal>
            <span>E também:</span>
            @foreach ($extras as $extra)<em>{{ $extra }}</em>@endforeach
        </div>
    </div>
</section>

<section class="site-section site-section-soft" id="por-dentro">
    <div class="site-container">
        <div class="section-head" data-reveal>
            <span class="eyebrow">Por dentro</span>
            <h2>Veja como é usar o Meu Cash</h2>
            <p>Telas de verdade do sistema, com dados de exemplo. No computador e no celular.</p>
        </div>
        <div class="showcase" data-reveal>
            <div class="showcase-tabs" role="tablist">
                @foreach ($shots as $i => [$file, $label, $text])
                    <button type="button" role="tab" class="showcase-tab @if ($i === 0) is-active @endif" data-shot="{{ $file }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}">
                        <b>{{ $label }}</b><span>{{ $text }}</span>
                    </button>
                @endforeach
            </div>
            <div class="showcase-stage">
                <div class="showcase-window">
                    <div class="mock-bar"><span></span><span></span><span></span><div class="mock-url">meucash · {{ strtolower($shots[0][1]) }}</div></div>
                    @foreach ($shots as $i => [$file, $label])
                        <picture class="showcase-shot @if ($i === 0) is-active @endif" data-shot="{{ $file }}">
                            <source srcset="{{ asset('img/site/'.$file.'.webp') }}" type="image/webp">
                            <img src="{{ asset('img/site/'.$file.'.jpg') }}" alt="Tela de {{ $label }} do Meu Cash" width="1440" height="900" loading="lazy" decoding="async">
                        </picture>
                    @endforeach
                </div>
                <div class="showcase-phone" aria-hidden="true">
                    <picture>
                        <source srcset="{{ asset('img/site/cel-venda.webp') }}" type="image/webp">
                        <img src="{{ asset('img/site/cel-venda.jpg') }}" alt="" width="390" height="844" loading="lazy" decoding="async">
                    </picture>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="site-section" id="como-funciona">
    <div class="site-container">
        <div class="section-head" data-reveal>
            <span class="eyebrow">Como funciona</span>
            <h2>Comece a usar hoje, em três passos</h2>
        </div>
        <ol class="steps">
            <li data-reveal>
                <span class="step-num">1</span>
                <h3>Crie a conta da loja</h3>
                <p>Informe seu nome, o nome da empresa e o e-mail. Você vira o administrador.</p>
            </li>
            <li data-reveal>
                <span class="step-num">2</span>
                <h3>Cadastre os produtos</h3>
                <p>Um por um, com foto e preço, ou todos de uma vez pela planilha.</p>
            </li>
            <li data-reveal>
                <span class="step-num">3</span>
                <h3>Venda e acompanhe</h3>
                <p>Cada venda atualiza o estoque, o caixa e as parcelas. O painel mostra o resultado na hora.</p>
            </li>
        </ol>
    </div>
</section>

<section class="site-section site-section-soft" id="area-do-cliente">
    <div class="site-container split">
        <div class="split-copy" data-reveal>
            <span class="eyebrow">Área do cliente</span>
            <h2>Seu cliente acompanha as próprias parcelas</h2>
            <p>Cada cliente recebe um código único, impresso no comprovante. Com ele, entra na área do cliente e vê o que comprou, o que já pagou e o que vence, sem precisar ligar para a loja.</p>
            <ul class="check-list">
                <li><x-icon name="check" width="18" height="18" /> Vê só as próprias compras, nunca as de outra pessoa</li>
                <li><x-icon name="check" width="18" height="18" /> Baixa o comprovante de cada compra em PDF</li>
                <li><x-icon name="check" width="18" height="18" /> Fala com a loja pelo WhatsApp com um toque</li>
                <li><x-icon name="check" width="18" height="18" /> Você troca o código quando quiser e o antigo para de funcionar</li>
            </ul>
            <a href="{{ route('portal.login') }}" class="btn btn-cta btn-cta-light"><span class="btn-cta-icon"><x-icon name="key" width="16" height="16" /></span>Sou cliente, quero entrar</a>
        </div>
        <div class="phone-wrap" aria-hidden="true" data-reveal>
            <div class="phone">
                <div class="phone-notch"></div>
                <div class="phone-screen">
                    <div class="phone-hello"><b>Olá, Ana</b><small>Suas compras na Loja do João</small></div>
                    <div class="phone-hero">
                        <small>Próxima parcela · V00128 · 2/3</small>
                        <strong>R$ 1.066,00</strong>
                        <span>Vence em 10/11 <em>em 12 dias</em></span>
                    </div>
                    <div class="phone-stats">
                        <div><small>Comprado</small><b>R$ 3.198</b></div>
                        <div><small>Pago</small><b class="ok">R$ 1.066</b></div>
                    </div>
                    <div class="phone-item">
                        <div><b>Compra V00128</b><small>iPhone 13 128GB</small></div>
                        <span class="pill pill-warning">Em aberto</span>
                    </div>
                    <div class="phone-progress"><span style="width: 33%"></span></div>
                    <div class="phone-btn"><x-icon name="receipt" width="14" height="14" /> Baixar comprovante</div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="site-section site-section-dark">
    <div class="site-container">
        <div class="section-head section-head-light" data-reveal>
            <span class="eyebrow">Segurança</span>
            <h2>Os dados da sua loja ficam com a sua loja</h2>
        </div>
        <div class="trust-grid">
            <div data-reveal><x-icon name="layers" width="22" height="22" /><h3>Empresas separadas</h3><p>Cada empresa só acessa as próprias informações, em todas as telas e relatórios.</p></div>
            <div data-reveal><x-icon name="key" width="22" height="22" /><h3>Acesso por perfil</h3><p>Administrador e funcionário têm permissões diferentes. Você decide quem entra.</p></div>
            <div data-reveal><x-icon name="note" width="22" height="22" /><h3>Histórico de ações</h3><p>Vendas, pagamentos e exclusões ficam registrados com data, hora e usuário.</p></div>
            <div data-reveal><x-icon name="download" width="22" height="22" /><h3>Backup todo dia</h3><p>Uma cópia completa dos dados é feita automaticamente todos os dias, e você exporta tudo em planilha quando quiser.</p></div>
        </div>
    </div>
</section>

<section class="site-section" id="duvidas">
    <div class="site-container faq-wrap">
        <div class="section-head section-head-left" data-reveal>
            <span class="eyebrow">Dúvidas</span>
            <h2>Perguntas frequentes</h2>
            <p>Não achou sua dúvida?@if (config('meucash.support_email')) Escreva para <a href="mailto:{{ config('meucash.support_email') }}">{{ config('meucash.support_email') }}</a>.@else Fale com a gente pelo e-mail de suporte.@endif</p>
        </div>
        <div class="faq">
            @foreach ($faq as $i => [$q, $a])
                <details @if ($i === 0) open @endif>
                    <summary>{{ $q }}<x-icon name="plus" width="18" height="18" /></summary>
                    <p>{{ $a }}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>

<section class="site-cta">
    <div class="site-container">
        <div class="cta-band" data-reveal>
            <div>
                <h2>Pronto para organizar a sua loja?</h2>
                <p>O Meu Cash está em versão beta: crie a conta, use grátis e ajude a decidir as próximas novidades.</p>
            </div>
            @auth
                <a href="{{ route('dashboard') }}" class="btn btn-cta btn-cta-white btn-cta-lg"><span class="btn-cta-icon"><x-icon name="home" width="18" height="18" /></span>Abrir o painel</a>
            @else
                <a href="{{ route('register') }}" class="btn btn-cta btn-cta-white btn-cta-lg"><span class="btn-cta-icon"><x-icon name="chevron-right" width="18" height="18" /></span>Criar minha conta</a>
            @endauth
        </div>
    </div>
</section>
@endsection

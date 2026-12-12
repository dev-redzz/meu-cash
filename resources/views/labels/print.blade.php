<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Etiquetas · {{ $store }}</title>
    @php
        [$pw, $ph] = $layout['page'];
        $w = $layout['w']; $h = $layout['h'];
        $sheet = $layout['sheet'];
        // Tamanhos de letra conforme a altura da etiqueta (em pontos tipográficos).
        [$fStore, $fName, $fPrice, $fDigits, $padY] = match (true) {
            $h >= 38 => [6.5, 9, 16, 6.5, 2.2],
            $h >= 28 => [6, 8, 12.5, 6, 1.8],
            $h >= 24 => [5.5, 7, 10.5, 5.5, 1.4],
            default => [5, 6.5, 9, 5, 1.1],
        };
        $nameLines = $h >= 24 || $w < 45 ? 2 : 1;
        // Etiqueta girada: a página troca largura por altura e o desenho gira dentro dela.
        [$PW, $PH] = $rotate ? [$ph, $pw] : [$pw, $ph];
        $turn = match ($rotate) {
            90 => 'translateX('.$ph.'mm) rotate(90deg)',
            270 => 'translateY('.$pw.'mm) rotate(-90deg)',
            default => 'none',
        };
    @endphp
    <style>
        @page { size: {{ $PW }}mm {{ $PH }}mm; margin: 0; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body { font-family: Arial, Helvetica, sans-serif; color: #000; background: #e8ecf3; }

        .bar { position: sticky; top: 0; z-index: 2; display: flex; gap: 14px; align-items: center; flex-wrap: wrap; padding: 12px 18px; background: #0b1426; color: #fff; font: 14px/1.4 system-ui, -apple-system, "Segoe UI", Arial, sans-serif; }
        .bar button { border: 0; border-radius: 999px; padding: 10px 20px; font: inherit; font-weight: 700; background: #2563eb; color: #fff; cursor: pointer; }
        .bar button:focus-visible { outline: 3px solid #93c5fd; outline-offset: 2px; }
        .bar strong { font-weight: 700; }
        .bar .muted { color: #b6c2d9; }
        .tips { max-width: 860px; margin: 14px auto 0; padding: 12px 16px; border-radius: 12px; background: #fff; border: 1px solid #d5dbe7; font: 13px/1.5 system-ui, -apple-system, "Segoe UI", Arial, sans-serif; color: #1f2a44; }
        .tips ul, .tips ol { padding-left: 20px; }
        .tips ol li { margin: 2px 0; }
        .tips-title { font-weight: 700; margin-bottom: 4px; }
        .tips-note { margin: 10px 0; padding: 8px 10px; border-radius: 8px; background: #f3f6fb; }
        .tips .warn { color: #b42318; font-weight: 600; }

        .pages { padding: 18px; display: flex; flex-direction: column; align-items: center; gap: 14px; }
        .page { position: relative; width: {{ $PW }}mm; height: {{ $PH }}mm; background: #fff; overflow: hidden; contain: size layout paint; box-shadow: 0 2px 10px rgba(15, 23, 42, .18); flex: none; }
        .turn { position: absolute; top: 0; left: 0; width: {{ $pw }}mm; height: {{ $ph }}mm; transform-origin: 0 0; transform: {{ $turn }}; }
        .rotate { display: inline-flex; gap: 6px; align-items: center; }
        .rotate a { color: #fff; text-decoration: none; border: 1px solid rgba(255, 255, 255, .35); border-radius: 999px; padding: 6px 12px; font-weight: 600; }
        .rotate a.on { background: #fff; color: #0b1426; border-color: #fff; }
        .rotate a:focus-visible { outline: 3px solid #93c5fd; outline-offset: 2px; }
        .grid { position: absolute; top: {{ $layout['top'] + $dy }}mm; left: {{ $layout['left'] + $dx }}mm; display: grid; grid-template-columns: repeat({{ $layout['cols'] }}, {{ $w }}mm); grid-auto-rows: {{ $h }}mm; column-gap: {{ $layout['gapx'] }}mm; row-gap: {{ $layout['gapy'] }}mm; }
        .label { width: {{ $w }}mm; height: {{ $h }}mm; overflow: hidden; padding: {{ $padY }}mm {{ $padX }}mm; display: flex; flex-direction: column; gap: {{ $h >= 28 ? 0.8 : 0.5 }}mm; outline: 1px dashed #c3ccda; outline-offset: -1px; }
        .label.empty { outline-style: dotted; }
        /* Bobina contínua: linha tracejada de corte entre uma etiqueta e outra (sai na impressão). */
        .roll .label + .label { border-top: .2mm dashed #000; }
        .top { display: flex; align-items: center; justify-content: space-between; gap: 1.2mm; flex: none; }
        .info { min-width: 0; flex: 1; }
        .store { font-size: {{ $fStore }}pt; text-transform: uppercase; letter-spacing: .05em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.15; }
        /* line-clamp corta o nome de verdade: só com overflow, o Chrome deixa a linha sobrando vazar por cima das barras ao imprimir várias páginas. */
        .name { font-size: {{ $fName }}pt; font-weight: 700; line-height: 1.12; max-height: {{ $nameLines * 1.12 }}em; overflow: hidden; overflow-wrap: anywhere; flex: none; display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: {{ $nameLines }}; line-clamp: {{ $nameLines }}; }
        /* Tamanho/cor vem antes do nome e em destaque: mesmo com nome comprido cortado, ele sempre aparece. */
        .vt { display: inline-block; background: #000; color: #fff; border-radius: .25em; padding: 0 .35em; margin-right: .35em; font-weight: 800; letter-spacing: .02em; }
        .price { font-size: {{ $fPrice }}pt; font-weight: 800; white-space: nowrap; letter-spacing: -.02em; line-height: 1; flex: none; }
        .price small { font-size: .55em; font-weight: 700; letter-spacing: 0; margin-right: .1em; }
        .code { flex: 1; min-height: 0; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; }
        .barcode { display: block; flex: 1; min-height: {{ $h >= 28 ? 7 : 5.5 }}mm; max-height: {{ $h >= 38 ? 15 : 12 }}mm; }
        .digits { font-size: {{ $fDigits }}pt; letter-spacing: .14em; line-height: 1; margin-top: .5mm; flex: none; font-weight: 700; font-variant-numeric: tabular-nums; }

        @media print {
            body { background: #fff; }
            .bar, .tips { display: none; }
            .pages { padding: 0; display: block; }
            .page { box-shadow: none; break-after: page; page-break-after: always; }
            .page:last-child { break-after: auto; page-break-after: auto; }
            .label { outline: none; }
        }
    </style>
</head>
<body>
<div class="bar">
    <button type="button" onclick="window.print()">Imprimir {{ $count }} {{ $count === 1 ? 'etiqueta' : 'etiquetas' }}</button>
    @unless ($sheet || $layout['roll'])
        <span class="rotate" aria-label="Girar a etiqueta"><span class="muted">Saiu de lado?</span>
            @foreach ([0 => 'Normal', 90 => 'Girar ↻', 270 => 'Girar ↺'] as $deg => $text)
                <a href="{{ request()->fullUrlWithQuery(['rotate' => $deg]) }}" @class(['on' => $rotate === $deg]) @if ($rotate === $deg) aria-current="true" @endif>{{ $text }}</a>
            @endforeach
        </span>
    @endunless
    <span><strong>{{ $layout['label'] }}</strong> <span class="muted">· {{ $layout['hint'] }} · {{ count($pages) }} {{ $sheet ? (count($pages) === 1 ? 'folha' : 'folhas') : ($layout['roll'] ? (count($pages) === 1 ? 'tira' : 'tiras') : (count($pages) === 1 ? 'linha' : 'linhas')) }}</span></span>
</div>
<div class="tips">
    <p class="tips-title">Antes de imprimir, confira na janela de impressão (Chrome: clique em <strong>Mais definições</strong>):</p>
    <ol>
        @if ($sheet)
            <li>Tamanho do papel: <strong>{{ $pw == 210 ? 'A4' : 'Carta (Letter)' }}</strong>.</li>
        @else
            <li>Destino: a impressora {{ $layout['roll'] ? 'de cupom' : 'térmica' }}. Tamanho do papel: <strong>{{ $layout['roll'] ? 'o de '.str_replace('.', ',', $pw).' mm de largura (ex.: '.str_replace('.', ',', $pw).'.00x297.00)' : str_replace('.', ',', $PW).' × '.str_replace('.', ',', $PH).' mm' }}</strong>. Se não aparecer, crie esse tamanho nas <em>Preferências de impressão</em> da impressora, no Windows.</li>
        @endif
        <li>Margens: <strong>Nenhuma</strong>.</li>
        <li>Escala: <strong>Padrão / 100%</strong> (nunca "Ajustar à página").</li>
        <li class="warn">Desmarque <strong>Cabeçalhos e rodapés</strong>. Marcado, sai a data, o endereço do site e o número da página no papel.</li>
    </ol>
    @unless ($sheet || $layout['roll'])
        <p class="tips-note"><strong>Saiu uma etiqueta e um pedaço grande em branco?</strong> A impressora não está reconhecendo o espaço entre as etiquetas. Nas <em>Preferências de impressão</em> da impressora (Painel de Controle › Impressoras), escolha o papel {{ str_replace('.', ',', $PW) }} × {{ str_replace('.', ',', $PH) }} mm e o tipo de mídia <strong>"Etiqueta com espaço (gap)"</strong>, e faça a <strong>calibração</strong> (na maioria das térmicas: segure o botão FEED até puxar 2 ou 3 etiquetas). Se o seu papel for um rolo liso, sem picote entre as etiquetas, use o modelo <strong>Bobina de cupom</strong>.</p>
    @endunless
    @if ($layout['roll'])
        <p class="tips-note">As etiquetas saem coladas, uma embaixo da outra, com uma linha tracejada para cortar.</p>
    @endif
    <ul>
        <li>Saiu deslocado? Volte e use o <strong>ajuste fino</strong> (milímetros para a direita/baixo). @if ($dx || $dy)Ajuste atual: {{ str_replace('.', ',', $dx) }} mm horizontal, {{ str_replace('.', ',', $dy) }} mm vertical.@endif</li>
        @if ($generated)<li>{{ $generated }} produto(s) não tinham código de barras e ganharam um código da loja.</li>@endif
        @if ($tooDense)<li class="warn">Código de barras comprido demais para esta etiqueta (as barras ficam finas e o leitor pode não ler): {{ implode(', ', array_slice($tooDense, 0, 5)) }}{{ count($tooDense) > 5 ? ' e mais '.(count($tooDense) - 5) : '' }}. Use uma etiqueta maior ou um código mais curto nesses produtos.</li>@endif
    </ul>
</div>
<div class="pages">
    @foreach ($pages as $slots)
        <div class="page{{ $layout['roll'] ? ' roll' : '' }}">
            <div class="turn"><div class="grid">
                @foreach ($slots as $label)
                    @if (! $label)
                        <div class="label empty"></div>
                    @else
                        @php $p = $label['product']; @endphp
                        <div class="label">
                            <div class="top">
                                <div class="info">
                                    @if ($showStore)<div class="store">{{ $store }}</div>@else<div class="name">@if ($p->variantLabel())<span class="vt">{{ $p->variantLabel() }}</span>@endif{{ $p->baseName() }}</div>@endif
                                </div>
                                @if ($showPrice)<div class="price"><small>R$</small>{{ number_format((float) $p->sale_price, 2, ',', '.') }}</div>@endif
                            </div>
                            @if ($showStore)<div class="name">@if ($p->variantLabel())<span class="vt">{{ $p->variantLabel() }}</span>@endif{{ $p->baseName() }}</div>@endif
                            <div class="code">
                                <div class="barcode" style="width: {{ $label['width'] }}mm">{!! str_replace('class="barcode"', 'width="100%" height="100%"', $label['svg']) !!}</div>
                                <div class="digits">{{ $p->barcode }}</div>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div></div>
        </div>
    @endforeach
</div>
</body>
</html>

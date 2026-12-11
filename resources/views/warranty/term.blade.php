<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Termo de garantia {{ $sale->code }}</title>
    @php
        $customer = $sale->customer;
        $phone = $customer && ($customer->whatsapp ?: $customer->phone) ? phone_br($customer->whatsapp ?: $customer->phone) : '';
        $d = $sale->sale_date;
        $plural = $sale->items->count() > 1;
        // Ícones simples em SVG (o gerador de PDF lê SVG embutido em <img>).
        $icon = function (string $paths, string $color = '#1554d1', int $size = 14) {
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="'.$color.'" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">'.$paths.'</svg>';

            return 'data:image/svg+xml;base64,'.base64_encode($svg);
        };
        $i = [
            'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
            'id' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 15h4M7 11h2"/><circle cx="16" cy="11" r="2"/>',
            'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
            'cal' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
            'phone' => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
            'cart' => '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.7 12.4a2 2 0 0 0 2 1.6h7.6a2 2 0 0 0 2-1.6L21 8H6"/>',
            'note' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>',
            'shield' => '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
            'check' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
            'x' => '<circle cx="12" cy="12" r="9"/><path d="m9 9 6 6M15 9l-6 6"/>',
            'alert' => '<path d="M12 8v5M12 16.5v.5"/>',
            'scale' => '<path d="M12 4v16M7 20h10M5 7h14M5 7l-3 6a3 3 0 0 0 6 0zM19 7l-3 6a3 3 0 0 0 6 0z"/>',
        ];
        $wave = 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="800" height="150" viewBox="0 0 800 150"><path d="M330 150 C 470 130, 640 95, 800 20 L800 150 Z" fill="#1e6bff" opacity=".55"/><path d="M420 150 C 560 138, 700 110, 800 64 L800 150 Z" fill="#3d8bff"/><path d="M0 150 L0 140 C 220 156, 520 126, 800 144 L800 150 Z" fill="#ffffff"/></svg>');
    @endphp
    <style>
        @page { margin: 0 0 44px 0; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; font-size: 9.4px; color: #1b2433; line-height: 1.36; }
        table { border-collapse: collapse; width: 100%; }

        .head { position: relative; background: #0a2463; color: #fff; height: 122px; overflow: hidden; }
        .head .wave { position: absolute; left: 0; bottom: 0; width: 100%; height: 122px; }
        .head-in { position: absolute; left: 36px; right: 40px; top: 14px; }
        .store-name { font-size: 14px; font-weight: bold; line-height: 1.1; color: #fff; }
        .store-doc { font-size: 8.5px; color: #b9c8ef; margin-top: 3px; }
        /* Com a logo da loja, o cabeçalho usa a cor do fundo da logo: ela se encaixa sem quadrado em volta. */
        .head.is-store-light { color: #0a2463; }
        .head.is-store-light .t1, .head.is-store-light .t2, .head.is-store-light .store-name { color: #0a2463; }
        .head.is-store-light .t3, .head.is-store-light .store-doc { color: #4a5a7d; }
        .head.is-store-light .title-cell { border-left-color: rgba(10, 36, 99, .3); }
        .head.is-store-light { border-bottom: 3px solid #1554d1; }
        .title-cell { border-left: 2px solid rgba(255,255,255,.55); padding-left: 20px; }
        .t1 { font-size: 15px; letter-spacing: 1px; color: #fff; }
        .t2 { font-size: 30px; font-weight: bold; font-style: italic; line-height: 1; color: #fff; letter-spacing: .5px; }
        .t3 { font-size: 9px; font-style: italic; font-weight: bold; color: #dce6ff; margin-top: 4px; }

        .wrap { padding: 8px 40px 0; }
        .box { border: 1px solid #b8cdf5; background: #f3f7ff; border-radius: 10px; padding: 9px 14px; }
        .info td { padding: 3px 0; vertical-align: middle; }
        .ico { display: inline-block; vertical-align: middle; }
        .ico img { vertical-align: middle; }
        .info .ic { width: 20px; } .info .ic .ico { width: 16px; }
        .info .k { width: 104px; font-weight: bold; color: #0a2463; }
        .info .sep { width: 1px; border-left: 1px solid #b8cdf5; }
        .info .gap { width: 16px; }

        table.list { margin-top: 10px; border: 1px solid #b8cdf5; }
        table.list th { background: #1554d1; color: #fff; text-align: left; font-size: 10px; padding: 7px 10px; }
        table.list td { padding: 5px 10px; border-bottom: 1px solid #dfe8fb; border-right: 1px solid #dfe8fb; font-size: 9.6px; }
        table.list td:last-child, table.list th:last-child { border-right: 0; text-align: right; }
        table.list .b { font-weight: bold; }
        table.list tfoot td { background: #dfe9ff; border-bottom: 0; font-weight: bold; color: #0a2463; }
        table.list tfoot .total { font-size: 11.5px; }

        .obs { margin-top: 9px; background: #e8f0ff; border-radius: 10px; padding: 8px 14px; }
        .obs .k { font-weight: bold; color: #0a2463; width: 92px; white-space: nowrap; }
        .obs .line { border-bottom: 1px solid #6b7fa8; }
        .obs .hint { font-size: 7.6px; font-style: italic; color: #4c5a76; padding-top: 4px; }

        .pill { display: inline-block; background: #0f3aa8; color: #fff; font-weight: bold; font-size: 11px; padding: 5px 16px 5px 8px; border-radius: 0 14px 14px 0; }
        .pill img { vertical-align: middle; margin-right: 5px; }
        .cond { margin-top: 12px; border: 1px solid #1554d1; border-radius: 10px; padding: 9px 14px 8px; }
        .cond-title { margin: -22px 0 6px -15px; }
        .cond p { margin: 0 0 6px; }
        .cols td { vertical-align: top; width: 50%; }
        .cols .left { padding-right: 12px; border-right: 1px solid #b8cdf5; }
        .cols .right { padding-left: 12px; }
        h3 { font-size: 10.5px; color: #0a2463; margin: 0 0 3px; }
        h3 img { vertical-align: middle; margin-right: 4px; }
        ul { margin: 0; padding-left: 14px; }
        ul li { margin: 0 0 1px; }

        .imp { margin-top: 12px; }
        ol { margin: 5px 0 0; padding-left: 18px; }
        ol li { margin: 0 0 1px; text-align: justify; }
        .legal { margin-top: 10px; background: #e8f0ff; border-radius: 8px; padding: 6px 12px; font-size: 7.8px; font-style: italic; color: #33415c; }
        .legal img { vertical-align: middle; margin-right: 6px; }
        .decl { margin: 9px 0 0; text-align: justify; }
        .place { margin-top: 6px; font-weight: bold; color: #0a2463; }
        .signs { margin-top: 30px; }
        .signs td { width: 50%; text-align: center; padding: 0 30px; vertical-align: top; }
        .sign-line { border-top: 1px solid #0a2463; padding-top: 4px; font-weight: bold; }
        .sub { font-size: 7.8px; color: #55627a; font-weight: normal; }

        .foot { position: fixed; left: 0; right: 0; bottom: -44px; height: 40px; background: #0a2463; color: #fff; }
        .foot-in { position: absolute; left: 40px; right: 40px; top: 10px; font-size: 7.8px; }
        .foot img { vertical-align: middle; width: 20px; height: 20px; margin-right: 6px; }
        .foot .muted { color: #b9c8ef; }
    </style>
</head>
<body>

<div class="foot"><div class="foot-in"><table><tr>
    <td>@if ($brandIcon)<img src="{{ $brandIcon }}" alt="">@endif<span>Emitido pelo <strong>Meu Cash</strong></span></td>
    <td style="text-align: right;" class="muted">{{ $company->name }} · Venda {{ $sale->code }} · {{ now()->format('d/m/Y H:i') }}</td>
</tr></table></div></div>

<div @class(['head', 'is-store-light' => $storeLogo && ! $storeLogo['dark']]) @if ($storeLogo) style="background: {{ $storeLogo['bg'] }};" @endif>
    <img class="wave" src="{{ $wave }}" alt="">
    <div class="head-in">
        <table><tr>
            @if ($storeLogo)
                <td style="width: {{ $storeLogo['w'] + 20 }}px; vertical-align: middle;"><img src="{{ $storeLogo['src'] }}" alt="{{ $company->name }}" style="width: {{ $storeLogo['w'] }}px; height: {{ $storeLogo['h'] }}px;"></td>
            @else
                <td style="width: 150px; vertical-align: middle;">@if ($brandLogo)<img src="{{ $brandLogo }}" alt="Meu Cash" style="height: 82px; width: 117px;">@endif</td>
            @endif
            <td class="title-cell" style="vertical-align: middle;">
                <div class="t1">TERMO DE</div>
                <div class="t2">GARANTIA</div>
                <div class="t3">Qualidade e confiança em cada compra</div>
            </td>
            <td style="vertical-align: middle; text-align: right; width: 210px;">
                <div class="store-name">{{ $company->name }}</div>
                @if ($company->document || $company->phone)
                    <div class="store-doc">{{ collect([$company->document ? 'CPF/CNPJ '.$company->document : null, $company->phone ? phone_br($company->phone) : null])->filter()->join(' · ') }}</div>
                @endif
            </td>
        </tr></table>
    </div>
</div>

<div class="wrap">
    <div class="box">
        <table class="info">
            <tr>
                <td class="ic"><span class="ico" style="width:18px;"><img src="{{ $icon($i['user']) }}" style="width:9px;height:9px;" alt=""></span></td><td class="k">Cliente:</td><td>{{ $sale->customerName() }}</td>
                <td class="gap"></td><td class="sep" rowspan="4"></td><td class="gap"></td>
                <td class="ic"><span class="ico" style="width:18px;"><img src="{{ $icon($i['phone']) }}" style="width:9px;height:9px;" alt=""></span></td><td class="k">Telefone:</td><td>{{ $phone ?: '—' }}</td>
            </tr>
            <tr>
                <td class="ic"><span class="ico" style="width:18px;"><img src="{{ $icon($i['id']) }}" style="width:9px;height:9px;" alt=""></span></td><td class="k">CPF:</td><td>{{ $customer?->document ?: '—' }}</td>
                <td class="gap"></td><td class="gap"></td>
                <td class="ic"><span class="ico" style="width:18px;"><img src="{{ $icon($i['cart']) }}" style="width:9px;height:9px;" alt=""></span></td><td class="k">Venda nº:</td><td>{{ $sale->code }}</td>
            </tr>
            <tr>
                <td class="ic"><span class="ico" style="width:18px;"><img src="{{ $icon($i['mail']) }}" style="width:9px;height:9px;" alt=""></span></td><td class="k">E-mail:</td><td>{{ $customer?->email ?: '—' }}</td>
                <td class="gap"></td><td class="gap"></td><td></td><td></td><td></td>
            </tr>
            <tr>
                <td class="ic"><span class="ico" style="width:18px;"><img src="{{ $icon($i['cal']) }}" style="width:9px;height:9px;" alt=""></span></td><td class="k">Data da compra:</td><td>{{ $d->format('d/m/Y') }}</td>
                <td class="gap"></td><td class="gap"></td><td></td><td></td><td></td>
            </tr>
        </table>
    </div>

    <table class="list">
        <thead><tr><th style="width: 36%;">Produto</th><th>Detalhes</th><th style="width: 22%;">Valor</th></tr></thead>
        <tbody>
        @foreach ($sale->items as $item)
            @php
                $p = $item->product;
                $details = array_filter([$p?->brand, $p?->model, $p?->color ? 'Cor '.$p->color : null, $p?->size ? 'Tam. '.$p->size : null]);
                foreach (\App\Support\ProductFields::values($p?->extra) as $label => $value) {
                    $details[] = $label.': '.$value;
                }
                if ($p?->barcode) {
                    $details[] = 'Cód. '.$p->barcode;
                }
                $qty = (float) $item->quantity != 1 ? ' ('.rtrim(rtrim(number_format((float) $item->quantity, 3, ',', ''), '0'), ',').' un.)' : '';
            @endphp
            <tr><td class="b">{{ $item->description }}{{ $qty }}</td><td>{{ implode(' · ', $details) ?: '—' }}</td><td>{{ money($item->total) }}</td></tr>
        @endforeach
        </tbody>
        <tfoot><tr><td></td><td style="text-align: right;">Valor da compra:</td><td class="total">{{ money($sale->total) }}</td></tr></tfoot>
    </table>

    <div class="obs">
        <table>
            <tr><td style="width: 22px;"><span class="ico" style="width:22px;"><img src="{{ $icon($i['note']) }}" style="width:12px;height:12px;" alt=""></span></td><td class="k">Observações:</td><td class="line">&nbsp;</td></tr>
            <tr><td></td><td></td><td class="line" style="height: 16px;">&nbsp;</td></tr>
            <tr><td></td><td colspan="2" class="hint">Use as observações para o que for importante: IMEI, nº de série, estado, acessórios entregues etc.</td></tr>
        </table>
    </div>

    <div class="cond" style="margin-top: 22px;">
        <div class="cond-title"><span class="pill"><span class="ico" style="width:21px;"><img src="{{ $icon($i['shield'], '#ffffff', 15) }}" style="width:11px;height:11px;" alt=""></span>CONDIÇÕES DA GARANTIA</span></div>
        <p>A {{ $company->name }} garante o funcionamento {{ $plural ? 'dos produtos descritos' : 'do produto descrito' }} acima pelo prazo de <strong>&nbsp;{{ $s['days'] }} dias</strong>, contados a partir da data da compra, conforme os termos abaixo.</p>
        <table class="cols"><tr>
            <td class="left">
                <h3><span class="ico" style="width:19px;"><img src="{{ $icon($i['check'], '#1554d1', 13) }}" style="width:9px;height:9px;" alt=""></span>A garantia cobre:</h3>
                <ul>@foreach ($s['covers'] as $line)<li>{{ $line }}</li>@endforeach</ul>
            </td>
            <td class="right">
                <h3><span class="ico" style="width:19px;"><img src="{{ $icon($i['x'], '#0a2463', 13) }}" style="width:9px;height:9px;" alt=""></span>A garantia NÃO cobre:</h3>
                <ul>@foreach ($s['excludes'] as $line)<li>{{ $line }}</li>@endforeach</ul>
            </td>
        </tr></table>
    </div>

    <div class="imp">
        <span class="pill" style="border-radius: 14px;"><span class="ico" style="width:21px;"><img src="{{ $icon('<circle cx="12" cy="12" r="10" fill="#ffffff" stroke="none"/><path d="M12 7v6M12 16.5v.5" stroke="#0f3aa8"/>', '#ffffff', 15) }}" style="width:11px;height:11px;" alt=""></span>Importante:</span>
        <ol>@foreach ($s['conditions'] as $line)<li>{{ $line }}</li>@endforeach</ol>
    </div>

    <div class="legal"><span class="ico" style="width:19px;"><img src="{{ $icon($i['scale'], '#0a2463', 13) }}" style="width:9px;height:9px;" alt=""></span>Esta garantia é complementar à garantia legal prevista no Código de Defesa do Consumidor (art. 26 da Lei 8.078/1990) e não a substitui.</div>

    <p class="decl"><strong>{{ \Illuminate\Support\Str::before($s['declaration'], ' ') }}</strong> {{ \Illuminate\Support\Str::after($s['declaration'], ' ') }}</p>
    <div class="place">{{ $s['city'] ? $s['city'].', ' : '' }}{{ $d->format('d/m/Y') }}</div>

    <table class="signs"><tr>
        <td><div class="sign-line">{{ $company->name }}<div class="sub">{{ $company->document ? 'CPF/CNPJ '.$company->document : 'Vendedor' }}</div></div></td>
        <td><div class="sign-line">{{ $sale->customerName() }}<div class="sub">Cliente</div></div></td>
    </tr></table>
</div>
</body>
</html>

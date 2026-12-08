@php
    $sale = $invoice->sale;
    $items = $sale->items;
    $doc = preg_replace('/\D/', '', (string) $sale->customer?->document);
    $fmtCnpj = fn ($v) => preg_match('/^(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})$/', preg_replace('/\D/', '', (string) $v), $m) ? "{$m[1]}.{$m[2]}.{$m[3]}/{$m[4]}-{$m[5]}" : $v;
    $cancelled = $invoice->status === 'cancelado';
    $pay = ['dinheiro' => 'Dinheiro', 'pix' => 'PIX', 'credito' => 'Cartão de crédito', 'debito' => 'Cartão de débito', 'transferencia' => 'Transferência', 'parcelado' => 'Crediário', 'outro' => 'Outros'][$sale->payment_method->value] ?? 'Outros';
    $qrText = 'SIMULACAO-MEUCASH|'.$invoice->access_key.'|'.number_format((float) $invoice->total, 2, '.', '');
@endphp
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $invoice->numberLabel() }} (simulação)</title>
    <style>
        /* DANFE NFC-e no formato de bobina (72 mm de área útil, como a POS80). */
        @page { size: 80mm 297mm; margin: 0; }
        * { box-sizing: border-box; }
        html { background: #e9ecf1; }
        body { margin: 0; font: 11px/1.35 Arial, Helvetica, sans-serif; color: #000; }
        .bar { position: sticky; top: 0; display: flex; gap: 10px; align-items: center; justify-content: center; padding: 10px; background: #0e1726; color: #fff; font: 600 13px/1.3 Arial, sans-serif; }
        .bar button { font: 700 13px Arial; padding: 8px 14px; border-radius: 8px; border: 0; background: #fff; color: #0e1726; cursor: pointer; }
        .paper { position: relative; width: 80mm; margin: 18px auto 40px; padding: 4mm; background: #fff; box-shadow: 0 6px 24px rgba(16, 24, 40, .18); overflow: hidden; }
        .c { text-align: center; }
        .b { font-weight: 700; }
        .sep { border-top: 1px dashed #000; margin: 6px 0; }
        h1 { font-size: 12px; margin: 0 0 2px; }
        .warn { margin: 6px 0; padding: 5px; border: 1.5px solid #000; text-align: center; font-weight: 800; font-size: 11px; letter-spacing: .02em; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 9.5px; border-bottom: 1px solid #000; padding: 2px 0; }
        td { vertical-align: top; padding: 2px 0; font-size: 10px; }
        .n { text-align: right; white-space: nowrap; }
        .items-head { display: flex; justify-content: space-between; font-size: 9.5px; font-weight: 700; border-bottom: 1px solid #000; padding-bottom: 2px; }
        .it { padding: 3px 0; font-size: 10px; border-bottom: 1px dotted #999; }
        .it .n { text-align: right; }
        .tot td { font-size: 11px; padding: 1px 0; }
        .tot .big td { font-size: 13px; font-weight: 800; }
        .key { font-family: "Courier New", monospace; font-size: 10px; letter-spacing: .02em; word-spacing: 2px; }
        #qr { display: flex; justify-content: center; margin: 6px 0; }
        #qr img, #qr svg { width: 32mm; height: 32mm; image-rendering: pixelated; }
        .stamp { position: absolute; top: 40%; left: 50%; transform: translate(-50%, -50%) rotate(-28deg); font: 900 34px Arial; color: rgba(196, 50, 10, .28); border: 5px solid rgba(196, 50, 10, .28); padding: 2px 14px; pointer-events: none; }
        @media print { html { background: #fff; } .bar { display: none; } .paper { margin: 0; box-shadow: none; width: 72mm; padding: 0; } }
    </style>
</head>
<body>
<div class="bar"><span>Nota simulada pelo Meu Cash: sem valor fiscal.</span><button type="button" onclick="window.print()">Imprimir</button></div>
<div class="paper">
    @if ($cancelled)<div class="stamp">CANCELADA</div>@endif
    <div class="c">
        <h1>{{ $s['trade_name'] ?: $s['legal_name'] }}</h1>
        <div>{{ $s['legal_name'] }}</div>
        <div>CNPJ: {{ $fmtCnpj($s['cnpj']) }} @if ($s['ie'])&nbsp; IE: {{ $s['ie'] }}@endif</div>
        <div>{{ trim($s['street'].', '.($s['number'] ?: 'S/N').' - '.$s['district']) }}</div>
        <div>{{ $s['city'] }} - {{ $s['uf'] }}</div>
    </div>
    <div class="sep"></div>
    <div class="c b">DANFE NFC-e - Documento Auxiliar da Nota Fiscal de Consumidor Eletrônica</div>
    <div class="warn">SIMULAÇÃO - SEM VALOR FISCAL<br>Não enviada à SEFAZ</div>

    <div class="items-head"><span>Cód. Descrição</span><span>Qtd x Vl un = Total</span></div>
    @foreach ($items as $i => $item)
        <div class="it">
            <div>{{ str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT) }} {{ $item->description }}</div>
            <div class="n">{{ rtrim(rtrim(number_format((float) $item->quantity, 3, ',', ''), '0'), ',') }} UN x {{ number_format((float) $item->unit_price, 2, ',', '.') }} = <b>{{ number_format((float) $item->total, 2, ',', '.') }}</b></div>
        </div>
    @endforeach
    <div class="sep"></div>
    <table class="tot">
        <tr><td>Qtd. total de itens</td><td class="n">{{ rtrim(rtrim(number_format((float) $items->sum('quantity'), 3, ',', ''), '0'), ',') }}</td></tr>
        <tr><td>Valor total R$</td><td class="n">{{ number_format((float) $items->sum('total'), 2, ',', '.') }}</td></tr>
        @if ((float) $sale->discount > 0)<tr><td>Desconto R$</td><td class="n">{{ number_format((float) $sale->discount, 2, ',', '.') }}</td></tr>@endif
        <tr class="big"><td>Valor a pagar R$</td><td class="n">{{ number_format((float) $invoice->total, 2, ',', '.') }}</td></tr>
        <tr><td>Forma de pagamento</td><td class="n">Valor pago R$</td></tr>
        <tr><td>{{ $pay }}</td><td class="n">{{ number_format((float) $invoice->total, 2, ',', '.') }}</td></tr>
    </table>
    <div class="sep"></div>
    <div class="c">Consulte pela chave de acesso no site da SEFAZ (simulação: não consta lá)</div>
    <div class="c key">{{ trim(chunk_split((string) $invoice->access_key, 4, ' ')) }}</div>
    <div class="sep"></div>
    <div class="c">{{ strlen($doc) === 11 ? 'CONSUMIDOR CPF: '.substr($doc, 0, 3).'.***.***-'.substr($doc, -2) : (strlen($doc) === 14 ? 'CONSUMIDOR CNPJ: '.$fmtCnpj($doc) : 'CONSUMIDOR NÃO IDENTIFICADO') }}</div>
    <div class="sep"></div>
    <div class="c b">NFC-e nº {{ str_pad((string) $invoice->number, 6, '0', STR_PAD_LEFT) }} Série {{ str_pad((string) $invoice->series, 3, '0', STR_PAD_LEFT) }} {{ ($invoice->authorized_at ?? $invoice->created_at)->format('d/m/Y H:i:s') }}</div>
    <div class="c">Protocolo de autorização: {{ $invoice->protocol }}</div>
    <div class="c">Data de autorização: {{ ($invoice->authorized_at ?? $invoice->created_at)->format('d/m/Y H:i:s') }}</div>
    <div id="qr" aria-label="QR Code da nota (simulação)"></div>
    <div class="c">Tributos totais incidentes (Lei Federal 12.741/2012): consulte o seu contador</div>
    <div class="c" style="margin-top:4px">Venda {{ $sale->code }}</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.js"></script>
<script>
    try {
        var q = qrcode(0, 'M');
        q.addData(@json($qrText));
        q.make();
        document.getElementById('qr').innerHTML = q.createSvgTag({ cellSize: 3, margin: 0, scalable: true });
    } catch (e) { document.getElementById('qr').textContent = '[QR Code]'; }
</script>
</body>
</html>

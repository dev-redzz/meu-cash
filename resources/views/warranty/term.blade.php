<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Termo de garantia {{ $sale->code }}</title>
    @php
        $customer = $sale->customer;
        $dash = '';
        $doc = $customer?->document;
        $phone = $customer && ($customer->whatsapp ?: $customer->phone) ? phone_br($customer->whatsapp ?: $customer->phone) : '';
        $d = $sale->sale_date;
        $plural = $sale->items->count() > 1;
    @endphp
    <style>
        @page { margin: 28px 44px 38px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.6px; color: #111; line-height: 1.32; }
        h1 { text-align: center; font-size: 16px; margin: 0 0 10px; letter-spacing: .2px; }
        table { border-collapse: collapse; width: 100%; }
        .f td { padding: 2px 0; vertical-align: bottom; }
        .f td.k { width: 1%; white-space: nowrap; font-weight: bold; padding-right: 6px; }
        .f td.v { border-bottom: 1px solid #333; font-weight: bold; padding-left: 4px; }
        .f td.sp { width: 16px; }
        table.list { margin-top: 10px; }
        table.list th { background: #f1f3f6; text-align: left; font-size: 8.8px; padding: 5px 7px; border-bottom: 1px solid #c9ced6; }
        table.list td { padding: 5px 7px; border-bottom: 1px solid #e3e6ea; vertical-align: top; }
        table.list tfoot td { border-bottom: 0; border-top: 1px solid #c9ced6; }
        .r { text-align: right; } .b { font-weight: bold; }
        h2 { font-size: 12.5px; margin: 12px 0 4px; }
        h3 { font-size: 10.5px; margin: 7px 0 2px; }
        ul { margin: 0; padding-left: 16px; }
        ul li { margin: 0 0 1px; }
        ol { margin: 0; padding-left: 18px; }
        ol li { margin: 0 0 2px; text-align: justify; }
        p { margin: 0 0 6px; text-align: justify; }
        .legal { margin-top: 8px; font-size: 8.6px; color: #444; }
        .keep { page-break-inside: avoid; }
        .place { margin-top: 14px; font-weight: bold; }
        .signs { margin-top: 30px; }
        .signs td { width: 50%; text-align: center; padding: 0 22px; vertical-align: top; }
        .line { border-top: 1px solid #111; padding-top: 4px; font-weight: bold; }
        .sub { font-size: 8.6px; color: #444; font-weight: normal; }
        .footer { position: fixed; bottom: -28px; left: 0; right: 0; text-align: center; font-size: 7.6px; color: #888; }
    </style>
</head>
<body>
<div class="footer">{{ $company->name }} · Venda {{ $sale->code }} · Termo emitido pelo Meu Cash em {{ now()->format('d/m/Y H:i') }}</div>

<h1>TERMO DE GARANTIA – {{ mb_strtoupper($company->name) }}</h1>

<table class="f">
    <tr><td class="k">Cliente:</td><td class="v" colspan="4">{{ $sale->customerName() }}</td></tr>
    <tr><td class="k">CPF:</td><td class="v">{{ $doc }}</td><td class="sp"></td><td class="k">Telefone:</td><td class="v">{{ $phone }}</td></tr>
    <tr><td class="k">E-mail:</td><td class="v" colspan="4">{{ $customer?->email }}</td></tr>
    <tr><td class="k">Data da compra:</td><td class="v">{{ $d->format('d / m / Y') }}</td><td class="sp"></td><td class="k">Venda nº:</td><td class="v">{{ $sale->code }}</td></tr>
</table>

<table class="list">
    <thead><tr><th>Produto</th><th>Detalhes</th><th style="text-align: right;">Valor</th></tr></thead>
    <tbody>
    @foreach ($sale->items as $item)
        @php
            $p = $item->product;
            $details = array_filter([$p?->brand, $p?->model, $p?->color ? 'Cor '.$p->color : null, $p?->size ? 'Tam. '.$p->size : null, $p?->barcode ? 'Cód. '.$p->barcode : null]);
            $qty = (float) $item->quantity != 1 ? ' ('.rtrim(rtrim(number_format((float) $item->quantity, 3, ',', ''), '0'), ',').' un.)' : '';
        @endphp
        <tr><td class="b">{{ $item->description }}{{ $qty }}</td><td>{{ implode(' · ', $details) ?: '—' }}</td><td class="r">{{ money($item->total) }}</td></tr>
    @endforeach
    </tbody>
    <tfoot><tr><td colspan="2" class="r b">Valor da compra</td><td class="r b">{{ money($sale->total) }}</td></tr></tfoot>
</table>

<table class="f" style="margin-top: 8px;">
    <tr><td class="k">Observações:</td><td class="v">&nbsp;</td></tr>
    <tr><td class="k"></td><td class="v">&nbsp;</td></tr>
</table>
<p class="legal" style="margin-top: 2px;">Use as observações para o que for importante: IMEI, nº de série, estado, acessórios entregues etc.</p>


<h2>CONDIÇÕES DA GARANTIA</h2>
<p>A {{ $company->name }} garante o funcionamento {{ $plural ? 'dos produtos descritos' : 'do produto descrito' }} acima pelo prazo de <strong>{{ $s['days'] }} dias</strong>, contados a partir da data da compra, conforme os termos abaixo.</p>

<div class="keep">
    <h3>A garantia cobre:</h3>
    <ul>@foreach ($s['covers'] as $line)<li>{{ $line }}</li>@endforeach</ul>
</div>

<div class="keep">
    <h3>A garantia NÃO cobre:</h3>
    <ul>@foreach ($s['excludes'] as $line)<li>{{ $line }}</li>@endforeach</ul>
</div>

<div class="keep">
    <h3>Importante:</h3>
    <ol>@foreach ($s['conditions'] as $line)<li>{{ $line }}</li>@endforeach</ol>
</div>

<p class="legal">Esta garantia é complementar à garantia legal prevista no Código de Defesa do Consumidor (art. 26 da Lei 8.078/1990) e não a substitui.</p>

<div class="keep">
    <p style="margin-top: 10px;">{{ $s['declaration'] }}</p>
    <p class="place">{{ $s['city'] ? $s['city'].', ' : '' }}{{ $d->format('d / m / Y') }}</p>

    <table class="signs">
        <tr>
            <td><div class="line">{{ $company->name }}<div class="sub">{{ $company->document ? 'CPF/CNPJ '.$company->document : 'Vendedor' }}</div></div></td>
            <td><div class="line">{{ $sale->customerName() }}<div class="sub">Cliente</div></div></td>
        </tr>
    </table>
</div>
</body>
</html>

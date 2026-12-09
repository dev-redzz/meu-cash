@php $font = "font-family:Inter,-apple-system,'Segoe UI',Roboto,Arial,sans-serif;"; @endphp
<!doctype html>
<html lang="pt-BR">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Fechamento do dia</title></head>
<body style="margin:0;padding:0;background:#f2f4f7;{{ $font }}color:#1f2937;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f2f4f7;padding:24px 12px;"><tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;">
    <tr><td style="background:#0d1b33;border-radius:14px 14px 0 0;padding:20px 26px;">
        <img src="{{ asset('img/logo-full.png') }}" alt="Meu Cash" height="40" style="display:block;height:40px;width:auto;">
    </td></tr>
    <tr><td style="background:#ffffff;padding:26px;border-radius:0 0 14px 14px;">
        <p style="margin:0 0 4px;font-size:13px;color:#6b7280;">{{ $s['company'] }}</p>
        <h1 style="margin:0 0 18px;font-size:21px;color:#111827;">Fechamento de {{ $s['day']->locale('pt_BR')->translatedFormat('l, d/m') }}</h1>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:15px;">
            <tr><td style="padding:8px 0;border-bottom:1px solid #eef0f4;color:#4b5563;">Vendas</td><td align="right" style="padding:8px 0;border-bottom:1px solid #eef0f4;font-weight:700;">{{ $s['sales_count'] }}, total {{ money($s['revenue']) }}</td></tr>
            <tr><td style="padding:8px 0;border-bottom:1px solid #eef0f4;color:#4b5563;">Entrou no caixa</td><td align="right" style="padding:8px 0;border-bottom:1px solid #eef0f4;font-weight:700;color:#15803d;">{{ money($s['received']) }}</td></tr>
            @if ($s['pix'] > 0)<tr><td style="padding:8px 0;border-bottom:1px solid #eef0f4;color:#4b5563;">No Pix</td><td align="right" style="padding:8px 0;border-bottom:1px solid #eef0f4;font-weight:700;">{{ money($s['pix']) }}</td></tr>@endif
            <tr><td style="padding:8px 0;color:#4b5563;">Parcelas pagas hoje</td><td align="right" style="padding:8px 0;font-weight:700;">{{ $s['installments_paid'] }}</td></tr>
        </table>
        <p style="margin:20px 0 6px;font-size:14px;font-weight:700;color:#111827;">Para amanhã</p>
        <p style="margin:0 0 22px;font-size:14px;color:#4b5563;line-height:1.6;">
            @if ($s['due_tomorrow'] || $s['overdue'] || $s['restock'])
                @if ($s['due_tomorrow']){{ $s['due_tomorrow'] }} {{ $s['due_tomorrow'] === 1 ? 'parcela vence' : 'parcelas vencem' }} amanhã.<br>@endif
                @if ($s['overdue'])<span style="color:#c0362c;font-weight:600;">{{ $s['overdue'] }} {{ $s['overdue'] === 1 ? 'cobrança atrasada' : 'cobranças atrasadas' }}.</span><br>@endif
                @if ($s['restock']){{ $s['restock'] }} {{ $s['restock'] === 1 ? 'produto para repor' : 'produtos para repor' }}.@endif
            @else
                Nada pendente. Bom descanso!
            @endif
        </p>
        <a href="{{ route('dashboard') }}" style="display:inline-block;background:#155eef;color:#fff;text-decoration:none;font-weight:700;font-size:14px;padding:11px 18px;border-radius:10px;">Abrir o Meu Cash</a>
        <p style="margin:22px 0 0;font-size:12px;color:#9ca3af;">Para não receber mais, desligue em Configurações › Empresa › Resumo do dia.</p>
    </td></tr>
</table>
</td></tr></table>
</body>
</html>

@php $font = "font-family:Inter,-apple-system,'Segoe UI',Roboto,Arial,sans-serif;"; @endphp
<!doctype html>
<html lang="pt-BR">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Confirme seu novo e-mail</title></head>
<body style="margin:0;padding:0;background:#f2f4f7;{{ $font }}color:#1f2937;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f2f4f7;padding:24px 12px;"><tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;">
    <tr><td style="background:#0d1b33;border-radius:14px 14px 0 0;padding:20px 26px;">
        <img src="{{ asset('img/logo-full.png') }}" alt="Meu Cash" height="40" style="display:block;height:40px;width:auto;">
    </td></tr>
    <tr><td style="background:#ffffff;padding:26px;border-radius:0 0 14px 14px;">
        <h1 style="margin:0 0 12px;font-size:20px;color:#111827;">Olá, {{ \Illuminate\Support\Str::before($user->name, ' ') }}</h1>
        <p style="margin:0 0 20px;font-size:15px;color:#4b5563;line-height:1.6;">Você pediu para trocar o e-mail da sua conta no Meu Cash para este endereço. Clique no botão para confirmar. O link vale por 60 minutos.</p>
        <a href="{{ $url }}" style="display:inline-block;background:#155eef;color:#fff;text-decoration:none;font-weight:700;font-size:14px;padding:11px 18px;border-radius:10px;">Confirmar novo e-mail</a>
        <p style="margin:22px 0 0;font-size:13px;color:#6b7280;line-height:1.5;">Se não foi você, ignore esta mensagem. Nada muda na sua conta.</p>
    </td></tr>
</table>
</td></tr></table>
</body>
</html>

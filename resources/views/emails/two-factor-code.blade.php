@php $font = "font-family:Inter,-apple-system,'Segoe UI',Roboto,Arial,sans-serif;"; @endphp
<!doctype html>
<html lang="pt-BR">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Código de acesso</title></head>
<body style="margin:0;padding:0;background:#f2f4f7;{{ $font }}color:#1f2937;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f2f4f7;padding:24px 12px;"><tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;">
    <tr><td style="background:#0d1b33;border-radius:14px 14px 0 0;padding:20px 26px;">
        <img src="{{ asset('img/logo-full.png') }}" alt="Meu Cash" height="40" style="display:block;height:40px;width:auto;">
    </td></tr>
    <tr><td style="background:#ffffff;padding:26px;border-radius:0 0 14px 14px;">
        <h1 style="margin:0 0 12px;font-size:20px;color:#111827;">Olá, {{ \Illuminate\Support\Str::before($user->name, ' ') }}</h1>
        <p style="margin:0 0 18px;font-size:15px;color:#4b5563;line-height:1.6;">Use este código para terminar de entrar no Meu Cash:</p>
        <div style="font-size:34px;font-weight:800;letter-spacing:10px;color:#111827;background:#f8fafc;border:1px solid #e4e7ec;border-radius:12px;padding:16px 0;text-align:center;margin:0 0 18px;">{{ $code }}</div>
        <p style="margin:0 0 10px;font-size:14px;color:#4b5563;line-height:1.6;">O código vale por {{ $minutes }} minutos. Não passe esse código para ninguém, nem para quem diz ser do Meu Cash.</p>
        <p style="margin:0;font-size:13px;color:#6b7280;line-height:1.5;">Não foi você? Alguém sabe sua senha: entre no Meu Cash e troque a senha em Minha conta.</p>
    </td></tr>
</table>
</td></tr></table>
</body>
</html>

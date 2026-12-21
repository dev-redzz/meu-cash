@php $font = "font-family:Inter,-apple-system,'Segoe UI',Roboto,Arial,sans-serif;"; @endphp
<!doctype html>
<html lang="pt-BR">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Novo acesso à sua conta</title></head>
<body style="margin:0;padding:0;background:#f2f4f7;{{ $font }}color:#1f2937;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f2f4f7;padding:24px 12px;"><tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;">
    <tr><td style="background:#0d1b33;border-radius:14px 14px 0 0;padding:20px 26px;">
        <img src="{{ asset('img/logo-full.png') }}" alt="Meu Cash" height="40" style="display:block;height:40px;width:auto;">
    </td></tr>
    <tr><td style="background:#ffffff;padding:26px;border-radius:0 0 14px 14px;">
        <h1 style="margin:0 0 12px;font-size:20px;color:#111827;">Olá, {{ \Illuminate\Support\Str::before($user->name, ' ') }}</h1>
        <p style="margin:0 0 16px;font-size:15px;color:#4b5563;line-height:1.6;">Sua conta no Meu Cash foi acessada por um aparelho que ainda não tinha sido usado.</p>
        <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;background:#f8fafc;border:1px solid #e4e7ec;border-radius:10px;margin:0 0 20px;">
            <tr><td style="padding:12px 14px;font-size:14px;color:#4b5563;line-height:1.7;">
                <b style="color:#111827;">Aparelho:</b> {{ $device->name }}<br>
                <b style="color:#111827;">Quando:</b> {{ $when }}<br>
                @if ($device->ip)<b style="color:#111827;">Endereço de internet (IP):</b> {{ $device->ip }}@endif
            </td></tr>
        </table>
        <p style="margin:0 0 18px;font-size:15px;color:#4b5563;line-height:1.6;">Se foi você, não precisa fazer nada.</p>
        <p style="margin:0 0 12px;font-size:15px;color:#111827;font-weight:700;">Não foi você?</p>
        <a href="{{ $url }}" style="display:inline-block;background:#d92d20;color:#fff;text-decoration:none;font-weight:700;font-size:14px;padding:11px 18px;border-radius:10px;">Sair de todos os aparelhos</a>
        <p style="margin:18px 0 0;font-size:13px;color:#6b7280;line-height:1.5;">O botão tira sua conta de todos os aparelhos e leva para a criação de uma senha nova. O link vale por 3 dias.</p>
    </td></tr>
</table>
</td></tr></table>
</body>
</html>

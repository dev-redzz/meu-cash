@extends('layouts.auth')

@section('title', 'Código de acesso')
@section('heading', 'Confirme que é você')
@section('subtitle')
Mandamos um código de 6 números para <b>{{ $email }}</b>. Ele vale por {{ \App\Services\TwoFactorService::MINUTES }} minutos.
@endsection

@section('content')
<form method="POST" action="{{ route('login.code.store') }}" novalidate>
    @csrf
    <x-input name="code" label="Código" inputmode="numeric" autocomplete="one-time-code" maxlength="7" pattern="[0-9 ]*" autofocus required class="two-factor-code" />
    <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" name="trust" id="trust" value="1" checked>
        <label class="form-check-label small" for="trust">Não pedir de novo neste aparelho por {{ \App\Services\LoginDeviceService::TRUST_DAYS }} dias</label>
    </div>
    <button type="submit" class="btn btn-primary btn-lg w-100">Entrar</button>
</form>
<form method="POST" action="{{ route('login.code.resend') }}" class="text-center mt-3">
    @csrf
    <button class="btn btn-link btn-sm">Não chegou? Mandar outro código</button>
</form>

<p class="auth-switch"><a href="{{ route('login') }}">Voltar para o login</a></p>
@endsection

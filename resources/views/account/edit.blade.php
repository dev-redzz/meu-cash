@extends('layouts.app')

@section('title', 'Minha conta')

@section('subtitle', 'Seus dados de acesso. Só você vê e muda o que está aqui.')

@php
    $device = function (?string $ua) {
        $ua = (string) $ua;
        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') => 'Opera',
            str_contains($ua, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'Navegador',
        };
        $system = match (true) {
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iPhone/iPad',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS') => 'Mac',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'aparelho',
        };
        $mobile = in_array($system, ['Android', 'iPhone/iPad'], true);

        return [$browser.' no '.$system, $mobile ? 'phone' : 'monitor'];
    };
@endphp

@section('content')
<div class="row g-3">
    <div class="col-xl-7">
        <section class="panel mb-3">
            <header class="form-section-head">
                @include('partials.avatar', ['person' => $user, 'size' => 40])
                <div class="min-w-0">
                    <h2 class="panel-title">Seus dados</h2>
                    <p class="form-section-desc">{{ $user->role->label() }} em {{ $user->company?->name }}</p>
                </div>
            </header>
            <div class="panel-body">
                <form method="POST" action="{{ route('account.profile') }}" class="row g-3 align-items-end">
                    @csrf @method('PUT')
                    <div class="col-md-8"><x-input name="name" label="Nome" :value="$user->name" required maxlength="120" autocomplete="name" class="mb-0" /></div>
                    <div class="col-md-4"><button class="btn btn-light w-100 mb-3">Salvar nome</button></div>
                </form>
                <div class="account-email">
                    <div class="min-w-0">
                        <div class="small text-muted-2">E-mail de acesso</div>
                        <div class="fw-semibold text-truncate">{{ $user->email }}</div>
                    </div>
                    <div class="d-flex flex-wrap gap-1 justify-content-end">
                        @if ($user->google_id)<span class="badge rounded-pill text-bg-light border">Entra com Google</span>@endif
                        @if ($user->hasPassword())<span class="badge rounded-pill text-bg-light border">Entra com senha</span>@endif
                    </div>
                </div>
            </div>
        </section>

        <section class="panel mb-3" id="senha">
            <header class="form-section-head">
                <span class="stat-icon accent-blue"><x-icon name="key" width="18" height="18" /></span>
                <div class="min-w-0">
                    <h2 class="panel-title">{{ $user->hasPassword() ? 'Trocar senha' : 'Criar senha' }}</h2>
                    <p class="form-section-desc">{{ $user->hasPassword() ? 'Ao trocar, os outros aparelhos conectados saem da sua conta.' : 'Hoje você entra só com o Google. Crie uma senha para entrar também com e-mail e senha.' }}</p>
                </div>
            </header>
            <div class="panel-body">
                <form method="POST" action="{{ route('account.password') }}">
                    @csrf @method('PUT')
                    @if ($user->hasPassword())
                        <x-input name="current_password" type="password" label="Senha atual" required autocomplete="current-password" />
                    @endif
                    <div class="row g-3">
                        <div class="col-md-6"><x-input name="password" type="password" label="Nova senha" required autocomplete="new-password" help="Pelo menos 8 caracteres, com letras e números." /></div>
                        <div class="col-md-6"><x-input name="password_confirmation" type="password" label="Repita a nova senha" required autocomplete="new-password" /></div>
                    </div>
                    <button class="btn btn-cta"><span class="btn-cta-icon"><x-icon name="lock" width="16" height="16" /></span>{{ $user->hasPassword() ? 'Trocar senha' : 'Criar senha' }}</button>
                </form>
            </div>
        </section>

        <section class="panel" id="email">
            <header class="form-section-head">
                <span class="stat-icon accent-violet"><x-icon name="note" width="18" height="18" /></span>
                <div class="min-w-0">
                    <h2 class="panel-title">Trocar e-mail</h2>
                    <p class="form-section-desc">Mandamos um link para o novo e-mail. A troca só vale depois que você clicar nele.</p>
                </div>
            </header>
            <div class="panel-body">
                <form method="POST" action="{{ route('account.email') }}" class="row g-3">
                    @csrf
                    <div class="{{ $user->hasPassword() ? 'col-md-6' : 'col-12' }}"><x-input name="email" type="email" label="Novo e-mail" required maxlength="190" autocomplete="email" /></div>
                    @if ($user->hasPassword())
                        <div class="col-md-6"><x-input name="email_password" type="password" label="Sua senha" required autocomplete="current-password" /></div>
                    @endif
                    <div class="col-12"><button class="btn btn-light">Enviar link de confirmação</button></div>
                </form>
            </div>
        </section>
    </div>

    <div class="col-xl-5">
        <section class="panel">
            <header class="form-section-head">
                <span class="stat-icon accent-green"><x-icon name="monitor" width="18" height="18" /></span>
                <div class="min-w-0">
                    <h2 class="panel-title">Aparelhos conectados</h2>
                    <p class="form-section-desc">Onde sua conta está aberta agora.</p>
                </div>
            </header>
            <ul class="list-unstyled mb-0 device-list">
                @forelse ($sessions as $session)
                    @php [$label, $icon] = $device($session->user_agent); @endphp
                    <li>
                        <span class="device-icon"><x-icon :name="$icon" width="18" height="18" /></span>
                        <div class="min-w-0 flex-grow-1">
                            <div class="fw-semibold">{{ $label }}</div>
                            <div class="small text-muted-2">{{ $session->id === $currentSession ? 'Este aparelho' : 'Ativo '.\Illuminate\Support\Carbon::createFromTimestamp($session->last_activity)->locale('pt_BR')->diffForHumans() }}</div>
                        </div>
                        @if ($session->id === $currentSession)<span class="badge rounded-pill text-bg-success">Agora</span>@endif
                    </li>
                @empty
                    <li class="text-muted-2 small">Só este aparelho.</li>
                @endforelse
            </ul>
            @if ($sessions->count() > 1)
                <div class="panel-body pt-0">
                    <form method="POST" action="{{ route('account.logout-others') }}">
                        @csrf
                        <button class="btn btn-light w-100" data-confirm="Sair da sua conta em todos os outros aparelhos? Este aqui continua conectado.">Sair dos outros aparelhos</button>
                    </form>
                    <p class="small text-muted-2 mt-2 mb-0">Use se esqueceu a conta aberta em outro computador ou se acha que alguém sabe sua senha.</p>
                </div>
            @endif
        </section>
    </div>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Minha conta')

@section('subtitle', 'Seus dados de acesso. Só você vê e muda o que está aqui.')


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

        <section class="panel mb-3" id="duas-etapas">
            <header class="form-section-head">
                <span class="stat-icon accent-{{ $user->two_factor || $twoFactorRequired ? 'green' : 'amber' }}"><x-icon name="lock" width="18" height="18" /></span>
                <div class="min-w-0">
                    <h2 class="panel-title">Login em duas etapas</h2>
                    <p class="form-section-desc">Ao entrar com e-mail e senha num aparelho novo, pedimos também um código enviado para o seu e-mail. Quem descobrir sua senha não entra sem ele.</p>
                </div>
            </header>
            <div class="panel-body">
                @if (! $user->hasPassword())
                    <p class="small text-muted-2 mb-0">Você entra com o Google, que já faz essa verificação. Se criar uma senha, pode ligar aqui também.</p>
                @elseif ($twoFactorRequired)
                    <div class="two-factor-state is-on"><x-icon name="check" width="16" height="16" /> Ligado: sua empresa exige o login em duas etapas.</div>
                @elseif ($user->two_factor)
                    <div class="two-factor-state is-on mb-3"><x-icon name="check" width="16" height="16" /> Ligado</div>
                    <form method="POST" action="{{ route('account.two-factor') }}" class="row g-2 align-items-end">
                        @csrf @method('PUT')
                        <input type="hidden" name="enabled" value="0">
                        <div class="col-sm-7"><x-input name="current_password" type="password" label="Senha atual, para desligar" autocomplete="current-password" class="mb-0" /></div>
                        <div class="col-sm-5 mb-3"><button class="btn btn-light w-100">Desligar</button></div>
                    </form>
                @else
                    <form method="POST" action="{{ route('account.two-factor') }}">
                        @csrf @method('PUT')
                        <input type="hidden" name="enabled" value="1">
                        <button class="btn btn-cta"><span class="btn-cta-icon"><x-icon name="lock" width="16" height="16" /></span>Ligar login em duas etapas</button>
                    </form>
                @endif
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
                    <p class="form-section-desc">Onde sua conta está aberta agora. Se ela for aberta num aparelho novo, avisamos no seu e-mail.</p>
                </div>
            </header>
            <ul class="list-unstyled mb-0 device-list">
                @forelse ($sessions as $session)
                    @php [$label, $icon] = \App\Support\DeviceName::from($session->user_agent); $isCurrent = $session->id === $currentSession; @endphp
                    <li>
                        <span class="device-icon"><x-icon :name="$icon" width="18" height="18" /></span>
                        <div class="min-w-0 flex-grow-1">
                            <div class="fw-semibold">{{ $label }}</div>
                            <div class="small text-muted-2">{{ $isCurrent ? 'Este aparelho' : 'Ativo '.\Illuminate\Support\Carbon::createFromTimestamp($session->last_activity)->locale('pt_BR')->diffForHumans() }}@if ($session->ip_address) · IP {{ $session->ip_address }}@endif</div>
                        </div>
                        @if ($isCurrent)
                            <span class="badge rounded-pill device-now">Agora</span>
                        @else
                            <form method="POST" action="{{ route('account.logout-device', \App\Support\DeviceName::sessionKey($session->id)) }}" data-confirm="Tirar sua conta do {{ $label }}?">
                                @csrf @method('DELETE')
                                <button class="btn btn-light btn-sm device-out">Sair</button>
                            </form>
                        @endif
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

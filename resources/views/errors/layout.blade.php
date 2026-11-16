@php
    // Em alguns erros a sessão nem chegou a ser carregada: sem ela, tratamos como visitante.
    try { $logged = auth()->check(); } catch (\Throwable) { $logged = false; }
    $home = $logged ? url('/dashboard') : url('/');
@endphp
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    @include('partials.theme-head')
    <title>@yield('title') · Meu Cash</title>
    @include('partials.head-assets')
</head>
<body class="error-body">
<main class="error-card" id="conteudo">
    <a href="{{ $home }}" class="error-logo" aria-label="Meu Cash, página inicial"><img src="{{ asset('img/logo-icon.png') }}" alt="" width="40" height="40"> <span>Meu Cash</span></a>
    <div class="error-code" aria-hidden="true">@yield('code')</div>
    <h1 class="error-title">@yield('title')</h1>
    <p class="error-text">@yield('message')</p>
    <div class="error-actions">
        @hasSection('actions')
            @yield('actions')
        @else
            <a href="{{ $home }}" class="btn btn-cta"><span class="btn-cta-icon"><x-icon name="home" width="16" height="16" /></span>{{ $logged ? 'Ir para o painel' : 'Ir para o início' }}</a>
            <button type="button" class="btn btn-light" data-error-back><x-icon name="arrow-left" width="16" height="16" /> Voltar</button>
        @endif
    </div>
    @hasSection('hint')<p class="error-hint">@yield('hint')</p>@endif
</main>
<script>
document.querySelectorAll('[data-error-back]').forEach(function (b) {
    if (history.length < 2) { b.hidden = true; return; }
    b.addEventListener('click', function () { history.back(); });
});
document.querySelectorAll('[data-error-reload]').forEach(function (b) { b.addEventListener('click', function () { location.reload(); }); });
</script>
</body>
</html>

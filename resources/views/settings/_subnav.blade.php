{{-- Segunda linha de abas dentro de uma aba de Configurações. Recebe $items = [[rótulo, rota, padrão], ...]. --}}
<nav class="settings-subnav mb-3" aria-label="{{ $label ?? 'Seções' }}">
    @foreach ($items as [$text, $route, $pattern])
        <a href="{{ route($route) }}" @class(['active' => request()->routeIs($pattern)]) @if (request()->routeIs($pattern)) aria-current="page" @endif>{{ $text }}</a>
    @endforeach
</nav>

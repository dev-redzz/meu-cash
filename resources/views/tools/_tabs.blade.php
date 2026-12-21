{{-- Ferramentas: uma barra de abas por categoria (produtos ou vendas), com um atalho para a outra. --}}
@php
    $isAdmin = auth()->user()->isAdmin();
    [$groupTitle, $groupIcon, $toolTabs, $groupKey] = \App\Support\ToolMenu::current($isAdmin) ?? ['Ferramentas', 'wrench', [], null];
@endphp
<nav class="mb-3" aria-label="{{ $groupTitle }}">
    <ul class="nav nav-tabs-plain tools-tabs">
        @foreach ($toolTabs as [$label, $route, $pattern, $icon])
            <li class="nav-item">
                <a @class(['nav-link', 'active' => request()->routeIs($pattern)]) href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>
                    <x-icon :name="$icon" width="15" height="15" /> {{ $label }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
@push('page-actions')
    <a href="{{ route('tools.index') }}" class="btn btn-cta btn-cta-light"><span class="btn-cta-icon"><x-icon name="wrench" width="16" height="16" /></span>Todas as ferramentas</a>
@endpush

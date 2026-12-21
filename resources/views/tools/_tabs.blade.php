{{-- Abas da categoria da ferramenta aberta. A lista completa, por categoria, fica em Ferramentas. --}}
@php [$groupTitle, $groupIcon, $toolTabs] = \App\Support\ToolMenu::current(auth()->user()->isAdmin()) ?? ['Ferramentas', 'wrench', []]; @endphp
<nav class="mb-3 tools-nav" aria-label="{{ $groupTitle }}">
    <a href="{{ route('tools.index') }}" class="tools-back"><x-icon name="arrow-left" width="15" height="15" /> Ferramentas <span class="text-muted-2">· {{ $groupTitle }}</span></a>
    @if (count($toolTabs) > 1)
        <ul class="nav nav-tabs-plain tools-tabs">
            @foreach ($toolTabs as [$label, $route, $pattern, $icon])
                <li class="nav-item">
                    <a @class(['nav-link', 'active' => request()->routeIs($pattern)]) href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>
                        <x-icon :name="$icon" width="15" height="15" /> {{ $label }}
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</nav>

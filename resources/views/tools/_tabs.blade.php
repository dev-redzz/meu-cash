{{-- Ferramentas: abas de lado, uma linha por categoria. --}}
@php $toolGroups = \App\Support\ToolMenu::visible(auth()->user()->isAdmin()); @endphp
<nav class="tools-nav mb-3" aria-label="Ferramentas">
    @foreach ($toolGroups as $key => [$groupTitle, $groupIcon, $items])
        <div class="tools-row">
            <span class="tools-row-title">{{ $groupTitle }}</span>
            <ul class="nav tools-tabs" aria-label="{{ $groupTitle }}">
                @foreach ($items as [$label, $route, $pattern, $icon])
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => request()->routeIs($pattern)]) href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>
                            <x-icon :name="$icon" width="15" height="15" /> {{ $label }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</nav>

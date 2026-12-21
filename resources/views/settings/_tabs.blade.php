@php
    $settingTabs = [
        ['Empresa', 'settings.edit', ['settings.edit']],
        ['Documentos', 'settings.documents', ['settings.documents*', 'tools.warranty*']],
        ['Produtos', 'tools.fields', ['tools.fields*']],
        ['Integrações', 'settings.integrations', ['settings.integrations', 'settings.payments*', 'settings.fiscal*']],
        ['Equipe', 'users.index', ['users.*']],
        ['Segurança', 'settings.security', ['settings.security*', 'audit.*']],
    ];
    if (config('billing.enabled')) {
        $settingTabs[] = ['Assinatura', 'billing.show', ['billing.*']];
    }
    $settingTabs[] = ['Exportar dados', 'export.index', ['export.*']];
@endphp
<ul class="nav nav-tabs-plain mb-3">
    @foreach ($settingTabs as [$label, $route, $patterns])
        <li class="nav-item"><a @class(['nav-link', 'active' => request()->routeIs(...$patterns)]) href="{{ route($route) }}" @if (request()->routeIs(...$patterns)) aria-current="page" @endif>{{ $label }}</a></li>
    @endforeach
</ul>

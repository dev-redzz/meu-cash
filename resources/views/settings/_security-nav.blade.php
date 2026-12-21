@include('settings._subnav', ['label' => 'Segurança', 'items' => [
    ['Acesso da equipe', 'settings.security', 'settings.security*'],
    ['Histórico de ações', 'audit.index', 'audit.*'],
]])

@extends('layouts.app')

@section('title', 'Configurações')

@section('content')
@include('settings._tabs')

<div class="integrations-intro">
    <h2 class="panel-title mb-1">Integrações</h2>
    <p class="text-muted-2 mb-0">Os serviços que você conecta ao Meu Cash. Clique em um para configurar ou trocar os dados.</p>
</div>

<div class="integrations-grid">
    @foreach ($items as $item)
        <a href="{{ $item['url'] }}" @class(['integration-card', 'is-on' => $item['on']])>
            @if ($item['on'])
                <span class="integration-check" aria-hidden="true"><x-icon name="check" width="14" height="14" /></span>
            @endif
            <span class="integration-logo accent-{{ $item['accent'] }}"><x-icon :name="$item['icon']" width="26" height="26" /></span>
            <span class="integration-name">{{ $item['name'] }}</span>
            <span class="integration-desc">{{ $item['desc'] }}</span>
            <span @class(['integration-status', 'is-on' => $item['on']])>
                <span class="visually-hidden">{{ $item['on'] ? 'Ativo:' : 'Pendente:' }}</span>{{ $item['status'] }}
            </span>
        </a>
    @endforeach
</div>

@if ($soon)
    <h3 class="integrations-soon-title">Em breve</h3>
    <div class="integrations-grid is-soon">
        @foreach ($soon as $item)
            <div class="integration-card is-soon" aria-disabled="true">
                <span class="integration-logo accent-slate"><x-icon :name="$item['icon']" width="26" height="26" /></span>
                <span class="integration-name">{{ $item['name'] }}</span>
                <span class="integration-desc">{{ $item['desc'] }}</span>
            </div>
        @endforeach
    </div>
@endif
@endsection

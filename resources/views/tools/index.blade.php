@extends('layouts.app')

@section('title', 'Ferramentas')

@section('subtitle', 'Tudo o que ajuda a configurar e organizar a loja, separado por assunto.')

@section('content')
<div class="tool-groups">
    @foreach (\App\Support\ToolMenu::visible(auth()->user()->isAdmin()) as $key => [$title, $icon, $items])
        <section class="tool-group" id="{{ $key }}">
            <h2 class="tool-group-title"><span class="stat-icon accent-{{ ['produtos' => 'violet', 'vendas' => 'green', 'equipe' => 'blue', 'ajuda' => 'amber'][$key] ?? 'slate' }}"><x-icon :name="$icon" width="18" height="18" /></span>{{ $title }}</h2>
            <div class="tool-grid">
                @foreach ($items as [$label, $route, $pattern, $itemIcon, $desc])
                    <a href="{{ route($route) }}" class="tool-card">
                        <span class="tool-card-icon"><x-icon :name="$itemIcon" width="18" height="18" /></span>
                        <span class="min-w-0">
                            <span class="tool-card-title">{{ $label }}</span>
                            <span class="tool-card-desc">{{ $desc }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @endforeach
</div>
@endsection

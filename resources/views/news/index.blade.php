@extends('layouts.app')

@section('title', 'O que há de novo')

@section('subtitle', 'As últimas melhorias do Meu Cash.')

@section('content')
<div class="news-list">
    @forelse ($items as $item)
        <article @class(['news-item', 'is-new' => in_array($item->id, $unseen, true)])>
            <div class="news-date">
                <span>{{ $item->published_at->translatedFormat('d') }}</span>
                <small>{{ $item->published_at->translatedFormat('M') }}</small>
            </div>
            <div class="min-w-0 flex-grow-1">
                <h2 class="news-title">@if (in_array($item->id, $unseen, true))<span class="news-badge">Novo</span>@endif{{ $item->title }}</h2>
                <p class="news-body">{{ $item->body }}</p>
            </div>
            @if ($item->url)
                <a href="{{ url($item->url) }}" class="btn btn-light btn-sm flex-shrink-0">Ver como usar</a>
            @endif
        </article>
    @empty
        <x-empty message="Ainda não há novidades por aqui." />
    @endforelse
</div>
@endsection

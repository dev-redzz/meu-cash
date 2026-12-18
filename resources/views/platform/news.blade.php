@extends('layouts.app')

@section('title', 'Novidades')

@section('subtitle')
    <a href="{{ route('platform.index') }}" class="back-link"><x-icon name="arrow-left" width="15" height="15" /> Plataforma</a>
@endsection

@section('content')
<div class="row g-3">
    <div class="col-xl-5">
        <form method="POST" action="{{ route('platform.news.store') }}" class="panel">
            @csrf
            <div class="panel-header"><h2 class="panel-title">Publicar novidade</h2></div>
            <div class="panel-body">
                <x-input name="title" label="Título" maxlength="120" required placeholder="Ex.: Orçamentos que viram venda" />
                <x-textarea name="body" label="Texto" rows="3" maxlength="400" required placeholder="Uma ou duas frases dizendo o que a loja ganha." />
                <x-input name="url" label="Link (opcional)" maxlength="255" placeholder="/orcamentos" help="Tela do Meu Cash que abre no botão &quot;Ver como usar&quot;." />
                <button class="btn btn-cta"><span class="btn-cta-icon"><x-icon name="sparkles" width="16" height="16" /></span>Publicar para todas as lojas</button>
            </div>
        </form>
    </div>
    <div class="col-xl-7">
        <div class="panel">
            <div class="panel-header"><h2 class="panel-title">Publicadas</h2></div>
            <ul class="list-unstyled mb-0 wait-list">
                @forelse ($items as $item)
                    <li>
                        <div class="min-w-0 flex-grow-1">
                            <div class="fw-semibold">{{ $item->title }}</div>
                            <div class="small text-muted-2">{{ $item->published_at->format('d/m/Y') }}{{ $item->url ? ' · '.$item->url : '' }}</div>
                        </div>
                        <form method="POST" action="{{ route('platform.news.destroy', $item) }}" data-confirm="Remover esta novidade?">@csrf @method('DELETE')<button class="icon-btn border-0 bg-transparent" aria-label="Remover {{ $item->title }}"><x-icon name="trash" width="15" height="15" /></button></form>
                    </li>
                @empty
                    <li class="text-muted-2">Nenhuma ainda.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection

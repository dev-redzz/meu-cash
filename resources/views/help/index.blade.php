@extends('layouts.app')

@section('title', 'Ajuda e suporte')

@section('subtitle', 'Passo a passo de cada tela. Não achou? Abra um chamado que a gente responde.')

@section('actions')
    <button type="button" class="btn btn-cta" data-bs-toggle="modal" data-bs-target="#feedbackModal"><span class="btn-cta-icon"><x-icon name="note" width="16" height="16" /></span>Abrir chamado</button>
@endsection

@section('content')
<div class="row g-3">
    <div class="col-xl-8">
        <section class="panel">
            <div class="panel-body pb-2">
                <input type="search" class="form-control" placeholder="Buscar na ajuda: caixa, etiqueta, desconto…" aria-label="Buscar na ajuda" data-help-search autofocus>
            </div>
            <div class="help-list" data-help-list>
                @foreach ($articles as $i => [$area, $title, $steps])
                    <details class="help-item" data-help-text="{{ mb_strtolower($area.' '.$title.' '.implode(' ', $steps)) }}" @if ($i === 0) open @endif>
                        <summary><span class="pill pill-info">{{ $area }}</span> <span class="fw-semibold">{{ $title }}</span></summary>
                        <ol>
                            @foreach ($steps as $step)<li>{{ $step }}</li>@endforeach
                        </ol>
                    </details>
                @endforeach
                <p class="panel-body small text-muted-2 mb-0" data-help-empty hidden>Nada encontrado. Abra um chamado e conte o que você precisa.</p>
            </div>
        </section>
    </div>
    <div class="col-xl-4">
        <section class="panel" id="chamados">
            <div class="panel-header"><h2 class="panel-title">Meus chamados</h2></div>
            @forelse ($tickets as $t)
                <div class="ticket-row">
                    <div class="d-flex justify-content-between gap-2">
                        <span class="small fw-semibold">#{{ $t->id }} · {{ $t->typeLabel() }}</span>
                        <span class="pill pill-{{ $t->statusColor() }}">{{ $t->statusLabel() }}</span>
                    </div>
                    <div class="small text-muted-2 mt-1">{{ \Illuminate\Support\Str::limit($t->message, 140) }}</div>
                    @if ($t->reply)
                        <div class="feedback-reply mt-2"><strong>Suporte:</strong> {{ $t->reply }} <span class="text-muted-2">· {{ $t->replied_at?->format('d/m H:i') }}</span></div>
                    @endif
                    <div class="small text-muted-2 mt-1">{{ $t->created_at->format('d/m/Y H:i') }}</div>
                </div>
            @empty
                <x-empty icon="note" message="Você ainda não abriu nenhum chamado." />
            @endforelse
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var input = document.querySelector('[data-help-search]');
    var items = document.querySelectorAll('[data-help-text]');
    var empty = document.querySelector('[data-help-empty]');
    input.addEventListener('input', function () {
        var q = input.value.trim().toLowerCase(), shown = 0;
        items.forEach(function (el) {
            var hit = !q || el.getAttribute('data-help-text').indexOf(q) !== -1;
            el.hidden = !hit; if (hit) shown++;
            if (q && hit) el.open = true;
        });
        empty.hidden = shown > 0;
    });
})();
</script>
@endpush

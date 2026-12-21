@extends('layouts.app')

@section('title', 'Aprovações')

@section('subtitle', 'O que a equipe pediu para você liberar: desconto acima do limite, cancelamento de venda e ajuste de estoque.')

@section('content')
@include('tools._tabs')
<section class="panel mb-3">
    <div class="panel-header"><h2 class="panel-title">Esperando você</h2><span class="pill {{ $pending->count() ? 'pill-warning' : 'pill-success' }}">{{ $pending->count() }}</span></div>
    @forelse ($pending as $a)
        <div class="approval-row">
            <div class="min-w-0 flex-grow-1">
                <div class="fw-semibold">{{ $a->typeLabel() }} · {{ $a->user?->firstName() ?? '—' }}</div>
                <div class="small text-muted-2">{{ $a->summary }} · {{ $a->created_at->diffForHumans() }}</div>
            </div>
            <form method="POST" action="{{ route('approvals.refuse', $a) }}">@csrf<button class="btn btn-light btn-sm">Recusar</button></form>
            <form method="POST" action="{{ route('approvals.approve', $a) }}">@csrf<button class="btn btn-success btn-sm"><x-icon name="check" width="14" height="14" /> Aprovar</button></form>
        </div>
    @empty
        <x-empty icon="check" message="Nada esperando aprovação." />
    @endforelse
</section>

@if ($recent->isNotEmpty())
    <section class="panel">
        <div class="panel-header"><h2 class="panel-title">Respondidos</h2></div>
        @foreach ($recent as $a)
            <div class="list-row small">
                <span class="min-w-0"><strong>{{ $a->typeLabel() }}</strong> · {{ $a->user?->firstName() }} · {{ $a->summary }}</span>
                <span class="text-nowrap"><span @class(['pill', 'pill-success' => $a->isApproved(), 'pill-danger' => ! $a->isApproved()])>{{ $a->isApproved() ? 'aprovado' : 'recusado' }}</span> <span class="text-muted-2">{{ $a->decider?->firstName() }} · {{ $a->decided_at?->format('d/m H:i') }}</span></span>
            </div>
        @endforeach
    </section>
@endif
@endsection

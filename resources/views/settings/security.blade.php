@extends('layouts.app')

@section('title', 'Configurações')

@section('content')
@include('settings._tabs')
@include('settings._security-nav')
<div class="row g-3">
    <div class="col-xl-4">
        <form method="POST" action="{{ route('settings.security.update') }}" class="panel">
            @csrf @method('PUT')
            <header class="form-section-head">
                <span class="stat-icon accent-{{ $required ? 'green' : 'amber' }}"><x-icon name="lock" width="18" height="18" /></span>
                <div class="min-w-0">
                    <h2 class="panel-title">Login em duas etapas</h2>
                    <p class="form-section-desc">Quem entrar com e-mail e senha num aparelho novo recebe um código no e-mail. O aparelho fica confirmado por 30 dias.</p>
                </div>
            </header>
            <div class="panel-body">
                <div class="form-check form-switch mb-2">
                    <input type="hidden" name="require_two_factor" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" name="require_two_factor" id="require_two_factor" value="1" @checked($required)>
                    <label class="form-check-label fw-semibold" for="require_two_factor">Exigir de toda a equipe</label>
                </div>
                <p class="small text-muted-2">Desligado, cada pessoa escolhe em Minha conta. Quem entra com Google usa a verificação do próprio Google.</p>
                <button class="btn btn-primary">Salvar</button>
            </div>
        </form>
    </div>
    <div class="col-xl-8">
        <section class="panel">
            <div class="panel-header"><h2 class="panel-title">Acesso da equipe</h2><span class="small text-muted-2">{{ $users->count() }}</span></div>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Pessoa</th><th>Duas etapas</th><th>Conectada em</th><th>Último uso</th><th class="text-end"><span class="visually-hidden">Ações</span></th></tr></thead>
                    <tbody>
                        @foreach ($users as $member)
                            @php
                                $s = $sessions[$member->id] ?? null;
                                $last = collect([$s?->last ? \Illuminate\Support\Carbon::createFromTimestamp($s->last) : null, isset($lastDevice[$member->id]) ? \Illuminate\Support\Carbon::parse($lastDevice[$member->id]) : null])->filter()->max();
                                $self = $member->is(auth()->user());
                            @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        @include('partials.avatar', ['person' => $member, 'size' => 30])
                                        <div class="min-w-0">
                                            <div class="fw-semibold">{{ $member->name }}@if ($self) <span class="small text-muted-2">(você)</span>@endif</div>
                                            <div class="small text-muted-2">{{ $member->email }}@unless ($member->active) · desativado @endunless</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if (! $member->hasPassword())
                                        <span class="pill pill-secondary">Só Google</span>
                                    @elseif ($required || $member->two_factor)
                                        <span class="pill pill-success">{{ $required && ! $member->two_factor ? 'Exigido' : 'Ligado' }}</span>
                                    @else
                                        <span class="pill pill-warning">Desligado</span>
                                    @endif
                                </td>
                                <td>{{ $s?->total ? $s->total.' '.($s->total == 1 ? 'aparelho' : 'aparelhos') : '—' }}</td>
                                <td class="small text-muted-2">{{ $last ? ($last->gt(now()->subMinute()) ? 'Agora' : $last->locale('pt_BR')->diffForHumans()) : 'Nunca' }}</td>
                                <td class="text-end">
                                    @if (! $self && $s?->total)
                                        <form method="POST" action="{{ route('settings.security.logout', $member) }}" data-confirm="Tirar {{ $member->firstName() }} de todos os aparelhos? Vai precisar entrar de novo.">
                                            @csrf
                                            <button class="btn btn-light btn-sm device-out">Tirar de todos</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
@endsection

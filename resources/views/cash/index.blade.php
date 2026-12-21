@extends('layouts.app')

@section('title', 'Caixa')

@section('subtitle', 'Abra com o troco, registre retiradas e feche conferindo cada forma de pagamento.')

@section('content')
@include('tools._tabs')
@if (! $session)
    <div class="row g-3">
        <div class="col-lg-5">
            <form method="POST" action="{{ route('cash.open') }}" class="panel">
                @csrf
                <div class="form-section-head"><span class="stat-icon accent-green"><x-icon name="wallet" width="18" height="18" /></span><div class="min-w-0"><h2 class="panel-title">Abrir o caixa</h2><p class="form-section-desc">Quanto tem de troco na gaveta agora?</p></div></div>
                <div class="panel-body">
                    <x-input name="opening_amount" label="Troco inicial" inputmode="decimal" value="100,00" required />
                    <button class="btn btn-cta"><span class="btn-cta-icon"><x-icon name="check" width="16" height="16" /></span>Abrir caixa</button>
                </div>
            </form>
        </div>
        <div class="col-lg-7">@include('cash._history')</div>
    </div>
@else
    @php $t = $totals; @endphp
    <div class="row g-3">
        <div class="col-xl-7">
            <section class="panel mb-3">
                <div class="panel-header"><h2 class="panel-title">Caixa aberto</h2><span class="pill pill-success">desde {{ $session->opened_at->format('d/m H:i') }} · {{ $session->opener?->firstName() }}</span></div>
                <div class="list-row"><span>Abriu com</span><span class="num">{{ money($t['opening']) }}</span></div>
                <div class="list-row"><span>Vendas e recebimentos em dinheiro</span><span class="num text-positive">+ {{ money($t['cashIn']) }}</span></div>
                @if ($t['cashOut'] > 0)<div class="list-row"><span>Saídas pagas em dinheiro</span><span class="num text-negative">− {{ money($t['cashOut']) }}</span></div>@endif
                <div class="list-row"><span>Retiradas (sangria)</span><span class="num text-negative">− {{ money($t['sangria']) }}</span></div>
                <div class="list-row"><span>Reforço de troco</span><span class="num text-positive">+ {{ money($t['suprimento']) }}</span></div>
                <div class="list-row fw-bold"><span>Esperado na gaveta</span><span class="num">{{ money($t['expected']) }}</span></div>
                @if ($session->movements->isNotEmpty())
                    <div class="panel-body pt-2 small text-muted-2">
                        @foreach ($session->movements as $m)
                            <div>{{ $m->created_at->format('H:i') }} · {{ \App\Models\CashMovement::TYPES[$m->type] }} de {{ money($m->amount) }} · {{ $m->user?->firstName() }}@if ($m->note) · {{ $m->note }}@endif</div>
                        @endforeach
                    </div>
                @endif
            </section>

            <form method="POST" action="{{ route('cash.move') }}" class="panel">
                @csrf
                <div class="panel-header"><h2 class="panel-title">Retirada ou reforço</h2></div>
                <div class="panel-body">
                    <div class="row g-2 align-items-end">
                        <div class="col-sm-4">
                            <label class="form-label" for="mv_type">Tipo</label>
                            <select name="type" id="mv_type" class="form-select">
                                @foreach (\App\Models\CashMovement::TYPES as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-sm-3"><x-input name="amount" label="Valor" inputmode="decimal" placeholder="0,00" required class="mb-0" /></div>
                        <div class="col-sm-5"><x-input name="note" label="Motivo" placeholder="Ex.: levou para o banco" maxlength="255" class="mb-0" /></div>
                        <div class="col-12"><button class="btn btn-light">Registrar</button></div>
                    </div>
                </div>
            </form>
        </div>

        <div class="col-xl-5">
            <form method="POST" action="{{ route('cash.close') }}" class="panel" data-confirm="Fechar o caixa agora?" x-data="{ counted: {}, sys: @js($t['byMethod']), expected: {{ $t['expected'] }} }">
                @csrf
                <div class="form-section-head"><span class="stat-icon accent-amber"><x-icon name="check" width="18" height="18" /></span><div class="min-w-0"><h2 class="panel-title">Fechar e conferir</h2><p class="form-section-desc">Conte a gaveta e confira o extrato do Pix e da maquininha.</p></div></div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Forma</th><th class="num">Sistema</th><th class="num">Contado</th><th class="num">Diferença</th></tr></thead>
                        <tbody>
                            @foreach ($methods as $key => $label)
                                @php $system = $key === 'dinheiro' ? $t['expected'] : ($t['byMethod'][$key] ?? 0); @endphp
                                @continue($key !== 'dinheiro' && $system <= 0)
                                <tr>
                                    <td>{{ $label }}@if ($key === 'dinheiro')<div class="small text-muted-2">na gaveta</div>@endif</td>
                                    <td class="num">{{ money($system) }}</td>
                                    <td class="num" style="width: 130px"><input type="text" inputmode="decimal" name="counts[{{ $key }}]" class="form-control form-control-sm text-end" placeholder="0,00" x-model="counted['{{ $key }}']" @if ($key === 'dinheiro') required @endif aria-label="Contado em {{ $label }}"></td>
                                    <td class="num">
                                        <template x-if="counted['{{ $key }}']">
                                            <span class="pill" :class="Math.abs(parseMoney(counted['{{ $key }}']) - {{ $system }}) < 0.01 ? 'pill-success' : 'pill-danger'"
                                                  x-text="Math.abs(parseMoney(counted['{{ $key }}']) - {{ $system }}) < 0.01 ? 'confere' : brl(parseMoney(counted['{{ $key }}']) - {{ $system }})"></span>
                                        </template>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="panel-body">
                    @error('counts.dinheiro')<div class="alert alert-danger py-2 small">{{ $message }}</div>@enderror
                    <x-input name="notes" label="Observação" placeholder="Opcional" maxlength="500" />
                    <p class="small text-muted-2">Se a gaveta não bater, a diferença entra no financeiro como ajuste, para o saldo ficar igual ao dinheiro de verdade.</p>
                    <button class="btn btn-cta"><span class="btn-cta-icon"><x-icon name="check" width="16" height="16" /></span>Fechar caixa</button>
                </div>
            </form>
            <div class="mt-3">@include('cash._history')</div>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
@endpush

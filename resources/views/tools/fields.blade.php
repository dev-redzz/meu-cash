@extends('layouts.app')

@section('title', 'Ferramentas de produtos')

@php
    $rows = collect($fields)->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values()->all();
    $rows = old('fields', $rows);
    while (count($rows) < \App\Support\ProductFields::MAX) {
        $rows[] = ['key' => '', 'label' => ''];
    }
    $used = collect($fields)->map(fn ($l) => mb_strtolower($l))->all();
@endphp

@section('content')
@include('tools._tabs')
<div class="row g-3">
    <div class="col-xl-7">
        <form method="POST" action="{{ route('tools.fields.update') }}" class="panel">
            @csrf @method('PUT')
            <header class="form-section-head">
                <span class="stat-icon accent-violet"><x-icon name="pencil" width="18" height="18" /></span>
                <div class="min-w-0">
                    <h2 class="panel-title">Campos do produto</h2>
                    <p class="form-section-desc">Crie os campos que a sua loja precisa e o Meu Cash não tem, como IMEI ou nº de série. Eles aparecem no cadastro do produto e saem no termo de garantia.</p>
                </div>
            </header>
            <div class="panel-body">
                <div class="field-suggest mb-3" aria-label="Sugestões">
                    <span class="small text-muted-2 me-1">Sugestões:</span>
                    @foreach (\App\Support\ProductFields::SUGGESTIONS as $suggestion)
                        <button type="button" class="field-chip" data-field-suggest="{{ $suggestion }}" @disabled(in_array(mb_strtolower($suggestion), $used, true))>+ {{ $suggestion }}</button>
                    @endforeach
                </div>
                @error('fields')<div class="alert alert-danger py-2 small">{{ $message }}</div>@enderror
                <ol class="field-rows">
                    @foreach ($rows as $i => $row)
                        <li>
                            <input type="hidden" name="fields[{{ $i }}][key]" value="{{ $row['key'] ?? '' }}">
                            <label class="visually-hidden" for="field-{{ $i }}">Campo {{ $i + 1 }}</label>
                            <input type="text" class="form-control" id="field-{{ $i }}" name="fields[{{ $i }}][label]" value="{{ $row['label'] ?? '' }}" maxlength="30" placeholder="{{ $i === 0 ? 'Ex.: IMEI' : 'Campo '.($i + 1).' (opcional)' }}" data-field-input>
                            @if (! empty($row['key']))
                                <button type="button" class="btn btn-light btn-sm" data-field-clear aria-label="Apagar o campo {{ $row['label'] }}"><x-icon name="trash" width="15" height="15" /></button>
                            @endif
                        </li>
                    @endforeach
                </ol>
                <p class="small text-muted-2">Até {{ \App\Support\ProductFields::MAX }} campos. Trocar o nome de um campo não apaga o que já foi preenchido nos produtos.</p>
                <button class="btn btn-cta"><span class="btn-cta-icon"><x-icon name="check" width="16" height="16" /></span>Salvar campos</button>
            </div>
        </form>
    </div>
    <div class="col-xl-5">
        <aside class="panel">
            <div class="panel-body">
                <h2 class="panel-title mb-2">Exemplos por tipo de loja</h2>
                <dl class="field-examples mb-3">
                    <dt>Celulares</dt><dd>IMEI, Saúde da bateria, Armazenamento</dd>
                    <dt>Eletrônicos</dt><dd>Nº de série, Voltagem</dd>
                    <dt>Joias e relógios</dt><dd>Material, Nº de série</dd>
                    <dt>Roupas</dt><dd>Nenhum: tamanho e cor já existem</dd>
                </dl>
                <h3 class="small fw-bold text-muted-2 mb-2">No termo de garantia</h3>
                <div class="field-term">
                    <b>iPhone 13 128 GB</b>
                    <span>Apple · A2633 · Cor Azul · IMEI: 356789123456789</span>
                </div>
                <p class="small text-muted-2 mt-3 mb-0">Dica: no caixa, dá para bipar ou digitar o IMEI para achar o aparelho, igual ao código de barras.</p>
            </div>
        </aside>
    </div>
</div>

@push('scripts')
<script>
(() => {
    document.querySelectorAll('[data-field-suggest]').forEach(btn => btn.addEventListener('click', () => {
        const empty = [...document.querySelectorAll('[data-field-input]')].find(i => !i.value.trim());
        if (!empty) return;
        empty.value = btn.dataset.fieldSuggest;
        btn.disabled = true;
        empty.focus();
    }));
    document.querySelectorAll('[data-field-clear]').forEach(btn => btn.addEventListener('click', () => {
        const input = btn.parentElement.querySelector('[data-field-input]');
        input.value = '';
        input.focus();
    }));
})();
</script>
@endpush
@endsection

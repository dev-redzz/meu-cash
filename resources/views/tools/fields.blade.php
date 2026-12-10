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
    <div class="col-xl-8">
        <form method="POST" action="{{ route('tools.fields.update') }}" class="panel">
            @csrf @method('PUT')
            <header class="form-section-head">
                <span class="stat-icon accent-violet"><x-icon name="pencil" width="18" height="18" /></span>
                <div class="min-w-0">
                    <h2 class="panel-title">Campos do produto</h2>
                    <p class="form-section-desc">Aparecem no cadastro do produto e saem no termo e no comprovante.</p>
                </div>
            </header>
            <div class="panel-body">
                <div class="field-suggest mb-3" aria-label="Sugestões">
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
                            <input type="text" class="form-control" id="field-{{ $i }}" name="fields[{{ $i }}][label]" value="{{ $row['label'] ?? '' }}" maxlength="30" placeholder="{{ $i === 0 ? 'Ex.: IMEI' : 'Nome do campo' }}" data-field-input>
                            @if (! empty($row['key']))
                                <button type="button" class="btn btn-light btn-sm" data-field-clear aria-label="Apagar o campo {{ $row['label'] }}"><x-icon name="trash" width="15" height="15" /></button>
                            @endif
                        </li>
                    @endforeach
                </ol>
                <button class="btn btn-cta mt-2"><span class="btn-cta-icon"><x-icon name="check" width="16" height="16" /></span>Salvar campos</button>
            </div>
        </form>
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

@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'help' => null, 'required' => false])
@php
    $id = $attributes->get('id', str_replace(['[', ']', '.'], '_', $name));
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $invalid = $errors->has($key);
    // Leitores de tela leem a ajuda e o erro junto com o campo.
    $describedBy = trim(($attributes->get('aria-describedby') ?? '').($help ? " {$id}-help" : '').($invalid ? " {$id}-error" : ''));
@endphp
<div class="mb-3">
    @if ($label)
        <label for="{{ $id }}" class="form-label">{{ $label }}@if ($required) <span class="text-danger" aria-hidden="true">*</span>@endif</label>
    @endif
    <input type="{{ $type }}" name="{{ $name }}" id="{{ $id }}" value="{{ $type === 'password' || $type === 'file' ? '' : old($key, $value) }}" @required($required)
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif @if ($invalid) aria-invalid="true" @endif
        {{ $attributes->except(['id', 'aria-describedby'])->class(['form-control', 'is-invalid' => $invalid]) }}>
    @error($key)<div class="invalid-feedback" id="{{ $id }}-error">{{ $message }}</div>@enderror
    @if ($help)<div class="form-text" id="{{ $id }}-help">{{ $help }}</div>@endif
</div>

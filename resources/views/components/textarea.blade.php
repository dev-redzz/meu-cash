@props(['name', 'label' => null, 'value' => null, 'rows' => 3, 'help' => null, 'required' => false])
@php
    $id = $attributes->get('id', str_replace(['[', ']', '.'], '_', $name));
    $invalid = $errors->has($name);
    $describedBy = trim(($help ? "{$id}-help" : '').($invalid ? " {$id}-error" : ''));
@endphp
<div class="mb-3">
    @if ($label)
        <label for="{{ $id }}" class="form-label">{{ $label }}@if ($required) <span class="text-danger" aria-hidden="true">*</span>@endif</label>
    @endif
    <textarea name="{{ $name }}" id="{{ $id }}" rows="{{ $rows }}" @required($required) @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif @if ($invalid) aria-invalid="true" @endif
        {{ $attributes->except('id')->class(['form-control', 'is-invalid' => $invalid]) }}>{{ old($name, $value) }}</textarea>
    @if ($help)<div class="form-text" id="{{ $id }}-help">{{ $help }}</div>@endif
    @error($name)<div class="invalid-feedback" id="{{ $id }}-error">{{ $message }}</div>@enderror
</div>

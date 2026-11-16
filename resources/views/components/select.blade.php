@props(['name', 'label' => null, 'options' => [], 'value' => null, 'placeholder' => null, 'required' => false, 'help' => null])
@php
    $id = $attributes->get('id', str_replace(['[', ']', '.'], '_', $name));
    $selected = (string) old($name, $value instanceof \BackedEnum ? $value->value : $value);
    $invalid = $errors->has($name);
    $describedBy = trim(($help ? "{$id}-help" : '').($invalid ? " {$id}-error" : ''));
@endphp
<div class="mb-3">
    @if ($label)
        <label for="{{ $id }}" class="form-label">{{ $label }}@if ($required) <span class="text-danger" aria-hidden="true">*</span>@endif</label>
    @endif
    <select name="{{ $name }}" id="{{ $id }}" @required($required) @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif @if ($invalid) aria-invalid="true" @endif
        {{ $attributes->except('id')->class(['form-select', 'is-invalid' => $invalid]) }}>
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($selected === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
    @error($name)<div class="invalid-feedback" id="{{ $id }}-error">{{ $message }}</div>@enderror
    @if ($help)<div class="form-text" id="{{ $id }}-help">{{ $help }}</div>@endif
</div>

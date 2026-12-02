@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'required' => false,
    'size' => '',
])

@php
    $inputId = $attributes->get('id', 'field_' . str_replace(['[', ']'], '_', $name));
    $sizeClass = $size === 'sm' ? 'form-control-sm' : '';
@endphp

<div>
    @if($label)
        <label for="{{ $inputId }}" class="form-label small fw-semibold">
            {{ $label }} @if($required)<span class="text-danger">*</span>@endif
        </label>
    @endif
    <input
        type="{{ $type }}"
        id="{{ $inputId }}"
        name="{{ $name }}"
        value="{{ old($name, $value) }}"
        @if($required) required @endif
        {{ $attributes->merge(['class' => "form-control {$sizeClass}" . ($errors->has($name) ? ' is-invalid' : '')]) }}
    >
    @error($name)
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

@props([
    'name',
    'label' => null,
    'required' => false,
    'size' => '',
])

@php
    $selectId = $attributes->get('id', 'select_' . str_replace(['[', ']'], '_', $name));
    $sizeClass = $size === 'sm' ? 'form-select-sm' : '';
@endphp

<div>
    @if($label)
        <label for="{{ $selectId }}" class="form-label small fw-semibold">
            {{ $label }} @if($required)<span class="text-danger">*</span>@endif
        </label>
    @endif
    <select
        id="{{ $selectId }}"
        name="{{ $name }}"
        @if($required) required @endif
        {{ $attributes->merge(['class' => "form-select {$sizeClass}" . ($errors->has($name) ? ' is-invalid' : '')]) }}
    >
        {{ $slot }}
    </select>
    @error($name)
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

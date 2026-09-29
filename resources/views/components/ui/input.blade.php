@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'hint' => null,
    'id' => null,
])

@php
    $id ??= $name;
    $invalid = $errors->has($name);
    $describedBy = collect([$hint ? "{$id}-hint" : null, $invalid ? "{$id}-error" : null])->filter()->implode(' ');
    $isPassword = $type === 'password';
@endphp

<div class="mb-3">
    <label for="{{ $id }}" class="form-label">{{ $label }}@if ($attributes->has('required')) <span class="text-danger" aria-hidden="true">*</span>@endif</label>
    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @unless ($isPassword) value="{{ old($name, $value) }}" @endunless
        {{ $attributes->class(['form-control', 'is-invalid' => $invalid]) }}
        @if ($invalid) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
    >
    @if ($hint)
        <div id="{{ $id }}-hint" class="form-text">{{ $hint }}</div>
    @endif
    @error($name)
        <div id="{{ $id }}-error" class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

@props(['name', 'label', 'id' => null, 'hint' => null, 'placeholder' => null])

@php
    $id ??= $name;
    $invalid = $errors->has($name);
    $describedBy = collect([$hint ? "{$id}-hint" : null, $invalid ? "{$id}-error" : null])->filter()->implode(' ');
@endphp

<div class="mb-3">
    <label for="{{ $id }}" class="form-label">{{ $label }}@if ($attributes->has('required')) <span class="text-danger" aria-hidden="true">*</span>@endif</label>
    <select id="{{ $id }}" name="{{ $name }}"
        {{ $attributes->class(['form-select', 'is-invalid' => $invalid]) }}
        @if ($invalid) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
        @if ($placeholder) <option value="">{{ $placeholder }}</option> @endif
        {{ $slot }}
    </select>
    @if ($hint) <div id="{{ $id }}-hint" class="form-text">{{ $hint }}</div> @endif
    @error($name) <div id="{{ $id }}-error" class="invalid-feedback">{{ $message }}</div> @enderror
</div>

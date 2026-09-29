@props(['name', 'label', 'value' => null, 'hint' => null, 'id' => null, 'rows' => 4])

@php
    $id ??= $name;
    $invalid = $errors->has($name);
    $describedBy = collect([$hint ? "{$id}-hint" : null, $invalid ? "{$id}-error" : null])->filter()->implode(' ');
@endphp

<div class="mb-3">
    <label for="{{ $id }}" class="form-label">{{ $label }}@if ($attributes->has('required')) <span class="text-danger" aria-hidden="true">*</span>@endif</label>
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}"
        {{ $attributes->class(['form-control', 'is-invalid' => $invalid]) }}
        @if ($invalid) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>{{ old($name, $value) }}</textarea>
    @if ($hint) <div id="{{ $id }}-hint" class="form-text">{{ $hint }}</div> @endif
    @error($name) <div id="{{ $id }}-error" class="invalid-feedback">{{ $message }}</div> @enderror
</div>

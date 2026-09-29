@props(['name', 'label', 'value' => null, 'hint' => null, 'id' => null, 'rows' => 4, 'old' => true])

@php
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id ??= trim(str_replace(['[', ']'], ['-', ''], $name), '-');
    $invalid = $errors->has($key);
    $describedBy = collect([$hint ? "{$id}-hint" : null, $invalid ? "{$id}-error" : null])->filter()->implode(' ');
@endphp

<div class="mb-3">
    <label for="{{ $id }}" class="form-label">{{ $label }}@if ($attributes->has('required')) <span class="text-danger" aria-hidden="true">*</span>@endif</label>
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}"
        {{ $attributes->class(['form-control', 'is-invalid' => $invalid]) }}
        @if ($invalid) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>{{ $old ? old($key, $value) : $value }}</textarea>
    @if ($hint) <div id="{{ $id }}-hint" class="form-text">{{ $hint }}</div> @endif
    @if ($invalid) <div id="{{ $id }}-error" class="invalid-feedback">{{ $errors->first($key) }}</div> @endif
</div>

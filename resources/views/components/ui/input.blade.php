@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'hint' => null,
    'id' => null,
    'old' => true, // set false in secondary forms so another form's flashed input never leaks in
])

@php
    // "variant[name]" → error/old key "variant.name"
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $id ??= trim(str_replace(['[', ']'], ['-', ''], $name), '-');
    $invalid = $errors->has($key);
    $describedBy = collect([$hint ? "{$id}-hint" : null, $invalid ? "{$id}-error" : null])->filter()->implode(' ');
    $isPassword = $type === 'password';
@endphp

<div class="mb-3">
    <label for="{{ $id }}" class="form-label">{{ $label }}@if ($attributes->has('required')) <span class="text-danger" aria-hidden="true">*</span>@endif</label>
    @if ($isPassword)
        <div class="input-group has-validation">
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @if ($type === 'email') spellcheck="false" autocapitalize="off" @endif
            @unless ($isPassword) value="{{ $old ? old($key, $value) : $value }}" @endunless
            {{ $attributes->class(['form-control', 'is-invalid' => $invalid]) }}
            @if ($invalid) aria-invalid="true" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        >
            <button type="button" class="btn btn-outline-secondary" data-toggle-password="{{ $id }}" aria-label="Hiện mật khẩu" aria-pressed="false">
                <i class="bi bi-eye" aria-hidden="true"></i>
            </button>
            @if ($invalid)
                <div id="{{ $id }}-error" class="invalid-feedback">{{ $errors->first($key) }}</div>
            @endif
        </div>
    @else
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @if ($type === 'email') spellcheck="false" autocapitalize="off" @endif
            @unless ($isPassword) value="{{ $old ? old($key, $value) : $value }}" @endunless
            {{ $attributes->class(['form-control', 'is-invalid' => $invalid]) }}
            @if ($invalid) aria-invalid="true" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        >
    @endif
    @if ($hint)
        <div id="{{ $id }}-hint" class="form-text">{{ $hint }}</div>
    @endif
    @if ($invalid && ! $isPassword)
        <div id="{{ $id }}-error" class="invalid-feedback">{{ $errors->first($key) }}</div>
    @endif
</div>

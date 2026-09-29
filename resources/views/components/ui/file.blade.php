@props(['name', 'label', 'hint' => null, 'id' => null, 'accept' => 'image/jpeg,image/png,image/webp'])

@php
    $id ??= $name;
    $key = rtrim($name, '[]');
    $invalid = $errors->has($key) || $errors->has("{$key}.*");
    $describedBy = collect([$hint ? "{$id}-hint" : null, $invalid ? "{$id}-error" : null])->filter()->implode(' ');
@endphp

<div class="mb-3">
    <label for="{{ $id }}" class="form-label">{{ $label }}</label>
    <input id="{{ $id }}" name="{{ $name }}" type="file" accept="{{ $accept }}"
        {{ $attributes->class(['form-control', 'is-invalid' => $invalid]) }}
        @if ($invalid) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif>
    @if ($hint) <div id="{{ $id }}-hint" class="form-text">{{ $hint }}</div> @endif
    @if ($invalid)
        <div id="{{ $id }}-error" class="invalid-feedback">
            {{ collect($errors->get($key))->merge(collect($errors->get("{$key}.*"))->flatten())->first() }}
        </div>
    @endif
</div>

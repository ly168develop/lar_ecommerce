@props(['name', 'value', 'label', 'checked' => false, 'id' => null])

@php($id ??= "{$name}-{$value}")

<div class="form-check">
    <input id="{{ $id }}" name="{{ $name }}" type="radio" value="{{ $value }}"
        @checked(old($name, $checked ? $value : null) == $value) {{ $attributes->class(['form-check-input']) }}>
    <label for="{{ $id }}" class="form-check-label">{{ $label }}</label>
</div>

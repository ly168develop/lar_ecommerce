@props(['name', 'label', 'id' => null])

@php($id ??= $name)

<div class="form-check mb-3">
    <input id="{{ $id }}" name="{{ $name }}" type="checkbox" value="1" @checked(old($name)) {{ $attributes->class(['form-check-input']) }}>
    <label for="{{ $id }}" class="form-check-label">{{ $label }}</label>
</div>

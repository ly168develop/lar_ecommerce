@props(['name', 'value', 'label', 'checked' => false, 'id' => null, 'card' => false, 'description' => null])

@php($id ??= "{$name}-{$value}")

<div @class(['form-check', 'choice-card ps-3' => $card])>
    <input id="{{ $id }}" name="{{ $name }}" type="radio" value="{{ $value }}"
        @checked(old($name, $checked ? $value : null) == $value) {{ $attributes->class(['form-check-input']) }}>
    <label for="{{ $id }}" @class(['form-check-label', 'stretched-link' => $card])>
        {{ $label }}
        @if ($description)<span class="d-block small text-body-secondary">{{ $description }}</span>@endif
    </label>
</div>
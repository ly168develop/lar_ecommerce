@props(['variant' => 'primary', 'type' => 'submit', 'href' => null])

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class(['btn', "btn-{$variant}"]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class(['btn', "btn-{$variant}"]) }}>
        <span class="spinner-border spinner-border-sm d-none me-1" aria-hidden="true"></span>{{ $slot }}
    </button>
@endif

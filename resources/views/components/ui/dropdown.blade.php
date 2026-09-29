@props(['label', 'align' => 'end', 'variant' => 'outline-secondary'])

<div class="dropdown">
    <button type="button" {{ $attributes->class(['btn', "btn-{$variant}", 'btn-sm', 'dropdown-toggle']) }}
            data-bs-toggle="dropdown" aria-expanded="false">{{ $label }}</button>
    <ul class="dropdown-menu dropdown-menu-{{ $align }}">{{ $slot }}</ul>
</div>

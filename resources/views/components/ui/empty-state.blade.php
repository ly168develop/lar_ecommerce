@props(['title', 'icon' => 'inbox', 'text' => null])

<div class="text-center py-5 px-3">
    <i class="bi bi-{{ $icon }} fs-1 text-body-tertiary" aria-hidden="true"></i>
    <p class="fw-semibold mt-2 mb-1">{{ $title }}</p>
    @if ($text) <p class="text-body-secondary small mb-3">{{ $text }}</p> @endif
    {{ $slot }}
</div>

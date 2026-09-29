@props(['label' => 'Đang tải…'])

<div {{ $attributes->class(['d-flex', 'align-items-center', 'gap-2', 'text-body-secondary']) }} role="status">
    <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
    <span>{{ $label }}</span>
</div>

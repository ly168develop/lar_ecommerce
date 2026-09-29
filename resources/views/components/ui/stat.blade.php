@props(['label', 'value', 'icon' => 'graph-up', 'hint' => null, 'href' => null])

<div class="card h-100">
    <div class="card-body d-flex align-items-start justify-content-between gap-3">
        <div>
            <div class="small text-body-secondary">{{ $label }}</div>
            <div class="fs-3 fw-semibold lh-sm mt-1">{{ $value }}</div>
            @if ($hint) <div class="small text-body-secondary mt-1">{{ $hint }}</div> @endif
        </div>
        <span class="rounded-3 bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 2.5rem; height: 2.5rem">
            <i class="bi bi-{{ $icon }}" aria-hidden="true"></i>
        </span>
    </div>
    @if ($href) <a href="{{ $href }}" class="stretched-link" aria-label="{{ $label }}"></a> @endif
</div>

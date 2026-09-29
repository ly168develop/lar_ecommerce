{{-- Star rating (value 0–5) with an accessible text alternative. --}}
@props(['value' => 0, 'count' => null, 'size' => ''])

@php($rounded = round((float) $value * 2) / 2)

<span {{ $attributes->class(['stars', 'text-warning', $size]) }}>
    <span aria-hidden="true">
        @for ($i = 1; $i <= 5; $i++)
            <i class="bi bi-star{{ $rounded >= $i ? '-fill' : ($rounded >= $i - 0.5 ? '-half' : '') }}"></i>
        @endfor
    </span>
    <span class="visually-hidden">Đánh giá {{ number_format((float) $value, 1, ',', '.') }} trên 5 sao</span>
    @if ($count !== null)<span class="text-body-secondary small ms-1">({{ $count }})</span>@endif
</span>

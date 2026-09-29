@props(['current', 'original' => null, 'size' => ''])

@php($onSale = $original !== null && $original > $current)

<span {{ $attributes->class(['price', $size]) }}>
    <span class="price-current {{ $onSale ? 'text-danger' : '' }}">{{ \App\Helpers\Money::format($current) }}</span>
    @if ($onSale)
        <s class="price-original text-body-secondary ms-1 small"><span class="visually-hidden">Giá gốc </span>{{ \App\Helpers\Money::format($original) }}</s>
        <span class="badge text-bg-danger ms-1">-{{ (int) round(($original - $current) / $original * 100) }}%</span>
    @endif
</span>

{{-- Compact product tile used by the home page blocks (sale badge or best-seller rank on the image). --}}
@props(['product', 'rank' => null])

@php
    $current = $product->currentPrice();
    $onSale = $product->isOnSale();
@endphp

<article class="tile">
    @if ($rank)
        <span class="tile-rank" aria-label="Hạng {{ $rank }}">{{ $rank }}</span>
    @elseif ($onSale)
        <span class="tile-badge">-{{ (int) round(($product->price - $current) / $product->price * 100) }}%</span>
    @endif
    <x-shop.image :path="$product->primaryImage?->path" :alt="$product->name" />
    <a href="{{ route('products.show', $product) }}" class="tile-name">{{ $product->name }}</a>
    <div class="mt-auto">
        <span class="tile-price">{{ \App\Helpers\Money::format($current) }}</span>
        @if ($onSale)<s class="tile-old ms-1">{{ \App\Helpers\Money::format($product->price) }}</s>@endif
        @if ($product->rating_count > 0)
            <div><x-shop.stars :value="$product->rating_avg" :count="$product->rating_count" class="small" /></div>
        @endif
    </div>
</article>

@props(['product', 'wishlisted' => false])

@php
    $stock = $product->availableStock();
    $url = route('products.show', $product);
@endphp

<article class="product-card h-100 position-relative">
    <div class="position-relative">
        <a href="{{ $url }}" tabindex="-1" aria-hidden="true" class="d-block">
            <x-shop.image :path="$product->primaryImage?->path" :alt="$product->name" />
        </a>
        <div class="position-absolute top-0 end-0 m-2"><x-shop.wishlist-button :product="$product" :active="$wishlisted" /></div>
        @if ($stock === 0)
            <span class="badge text-bg-dark position-absolute bottom-0 start-0 m-2">Hết hàng</span>
        @endif
    </div>
    <div class="pt-2">
        @if ($product->brand)<div class="small text-body-secondary">{{ $product->brand->name }}</div>@endif
        <h3 class="h6 mb-1"><a href="{{ $url }}" class="text-reset text-decoration-none stretched-link-fix">{{ $product->name }}</a></h3>
        @if ($product->rating_count > 0)<div><x-shop.stars :value="$product->rating_avg" :count="$product->rating_count" class="small" /></div>@endif
        <x-shop.price :current="$product->currentPrice()" :original="$product->isOnSale() ? $product->price : null" />
    </div>
</article>

@extends('layouts.client')

@php
    $variants = $product->has_variants ? $product->variants : collect();
    $useVariants = $variants->isNotEmpty();
    $selected = $useVariants ? ($variants->first(fn ($v) => ($v->inventory?->available() ?? 0) > 0) ?? $variants->first()) : null;

    $available = $useVariants ? $variants->sum(fn ($v) => $v->inventory?->available() ?? 0) : $product->availableStock();
    $current = $selected ? $selected->effectivePrice($product) : $product->currentPrice();
    $original = $selected
        ? ($selected->listPrice($product) > $current ? $selected->listPrice($product) : null)
        : ($product->isOnSale() ? $product->price : null);

    $pageTitle = $product->seo_title ?: $product->name;
    $pageDescription = $product->seo_description ?: $product->short_description ?: \Illuminate\Support\Str::limit(strip_tags((string) $product->description), 160);
    $imageUrls = $product->images->map(fn ($i) => \App\Helpers\Media::url($i->path))->all();

    $prices = $useVariants ? $variants->map(fn ($v) => $v->effectivePrice($product)) : collect([$product->currentPrice()]);
    $schema = array_filter([
        '@'.'context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product->name,
        'sku' => $product->sku,
        'description' => $pageDescription,
        'image' => $imageUrls ?: null,
        'brand' => $product->brand ? ['@type' => 'Brand', 'name' => $product->brand->name] : null,
        'offers' => [
            '@type' => 'Offer',
            'url' => route('products.show', $product),
            'priceCurrency' => 'VND',
            'price' => $prices->min(),
            'availability' => 'https://schema.org/'.($available > 0 ? 'InStock' : 'OutOfStock'),
        ],
        'aggregateRating' => $product->rating_count > 0 ? [
            '@type' => 'AggregateRating',
            'ratingValue' => (float) $product->rating_avg,
            'reviewCount' => $product->rating_count,
        ] : null,
    ]);
@endphp

@section('title', $pageTitle)
@if ($preview)
    @section('robots', 'noindex,nofollow')
@endif
@section('description', $pageDescription)

@push('head')
    <x-seo :title="$pageTitle" :description="$pageDescription" type="product" :canonical="route('products.show', $product)" :image="$imageUrls[0] ?? null" />
    <x-seo.breadcrumbs :items="[['Trang chủ', route('home')], ...collect($trail)->map(fn ($c) => [$c->name, route('categories.show', $c)])->all(), [$product->name, route('products.show', $product)]]" />
    <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush

@section('content')
    @if ($preview)
        <x-ui.alert type="warning">
            <strong>Chế độ xem trước.</strong> Sản phẩm này (trạng thái: {{ $product->status->label() }}) chưa hiển thị với khách hàng.
            @can('products.update')<a href="{{ route('admin.products.edit', $product) }}">Chỉnh sửa</a>@endcan
        </x-ui.alert>
    @endif
    <nav aria-label="Đường dẫn">
        <ol class="breadcrumb mb-3">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Trang chủ</a></li>
            @foreach ($trail as $node)
                <li class="breadcrumb-item"><a href="{{ route('categories.show', $node) }}">{{ $node->name }}</a></li>
            @endforeach
            <li class="breadcrumb-item active" aria-current="page">{{ $product->name }}</li>
        </ol>
    </nav>

    <div class="row g-4 g-lg-5 mb-5">
        <div class="col-lg-6">
            <div id="gallery" class="sticky-panel">
                <x-shop.image id="gallery-main" :path="$product->images->first()?->path" :alt="$product->images->first()?->alt ?: $product->name" :thumb="false" :priority="true" />
                @if ($product->images->count() > 1)
                    <div class="d-flex flex-wrap gap-2 mt-2">
                        @foreach ($product->images as $image)
                            <button type="button" class="gallery-thumb" data-gallery-src="{{ \App\Helpers\Media::url($image->path) }}" data-gallery-alt="{{ $image->alt ?: $product->name }}"
                                    aria-label="Xem ảnh {{ $loop->iteration }}" aria-current="{{ $loop->first ? 'true' : 'false' }}">
                                <x-shop.image :path="$image->path" :alt="''" />
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="col-lg-6">
            @if ($product->brand)<div class="text-body-secondary">{{ $product->brand->name }}</div>@endif
            <h1 class="h2 mb-2">{{ $product->name }}</h1>
            <div class="small text-body-secondary mb-3">SKU: <span id="product-sku">{{ $selected?->sku ?? $product->sku }}</span></div>

            <div class="fs-3 mb-2" id="product-price" aria-live="polite">
                <x-shop.price :current="$current" :original="$original" />
            </div>
            <div class="mb-3" id="product-stock" aria-live="polite"><x-shop.stock :available="$selected ? ($selected->inventory?->available() ?? 0) : $available" /></div>

            @if ($product->short_description)
                <p>{{ $product->short_description }}</p>
            @endif

            <form method="POST" action="{{ route('cart.store') }}" class="mb-3" novalidate>
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
            @if ($useVariants)
                <fieldset class="mb-3" id="variant-picker">
                    <legend class="form-label fs-6">Lựa chọn</legend>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($variants as $variant)
                            @php($vAvailable = $variant->inventory?->available() ?? 0)
                            <div>
                                <input type="radio" class="btn-check" name="variant_id" id="variant-{{ $variant->id }}" value="{{ $variant->id }}"
                                       autocomplete="off" @checked($selected?->is($variant)) @disabled($vAvailable <= 0)
                                       data-sku="{{ $variant->sku }}">
                                <label class="btn btn-outline-secondary" for="variant-{{ $variant->id }}">{{ $variant->name }}@if ($vAvailable <= 0) <span class="visually-hidden">(hết hàng)</span>@endif</label>
                                <template data-price-for="{{ $variant->id }}">
                                    <x-shop.price :current="$variant->effectivePrice($product)" :original="$variant->listPrice($product) > $variant->effectivePrice($product) ? $variant->listPrice($product) : null" />
                                </template>
                                <template data-stock-for="{{ $variant->id }}"><x-shop.stock :available="$vAvailable" /></template>
                            </div>
                        @endforeach
                    </div>
                </fieldset>
            @endif

                @error('notice')<div class="text-danger small mb-2" role="alert">{{ $message }}</div>@enderror
                <div class="d-flex flex-wrap align-items-end gap-2">
                    <div>
                        <label for="quantity" class="form-label small mb-1">Số lượng</label>
                        <input id="quantity" name="quantity" type="number" min="1" max="{{ config('shop.cart.max_quantity_per_line') }}" value="1"
                               inputmode="numeric" class="form-control qty-input-lg" @disabled($available <= 0 || $preview)>
                    </div>
                    <x-ui.button class="btn-lg" :disabled="$available <= 0 || $preview"><i class="bi bi-bag-plus me-1" aria-hidden="true"></i>Thêm vào giỏ</x-ui.button>
                </div>
            </form>

            <div class="d-flex align-items-center gap-3 mb-4">
                <x-shop.wishlist-button :product="$product" :active="$inWishlist" />
                <span class="small text-body-secondary">{{ $inWishlist ? 'Đã có trong yêu thích' : 'Lưu vào yêu thích' }}</span>
            </div>

            <ul class="trust-list mb-4">
                <li><i class="bi bi-truck" aria-hidden="true"></i>Miễn phí vận chuyển cho đơn từ {{ \App\Helpers\Money::format((int) \App\Helpers\Settings::get('shipping.free_threshold')) }}</li>
                <li><i class="bi bi-arrow-repeat" aria-hidden="true"></i>Đổi trả trong 7 ngày</li>
                <li><i class="bi bi-shield-check" aria-hidden="true"></i>Thanh toán an toàn</li>
            </ul>

            <dl class="row small mb-0">
                <dt class="col-4 text-body-secondary">Danh mục</dt>
                <dd class="col-8"><a href="{{ route('categories.show', $product->category) }}">{{ $product->category->name }}</a></dd>
                @if ($product->rating_count > 0)
                    <dt class="col-4 text-body-secondary">Đánh giá</dt>
                    <dd class="col-8"><a href="#reviews" class="text-reset"><x-shop.stars :value="$product->rating_avg" :count="$product->rating_count" /></a></dd>
                @endif
            </dl>
        </div>
    </div>

    @if (filled($product->description))
        <section class="mb-5" aria-labelledby="desc-title">
            <h2 class="h4" id="desc-title">Mô tả sản phẩm</h2>
            <div class="prose">{!! nl2br(e($product->description)) !!}</div>
        </section>
    @endif

    @include('client.products._reviews')

    @if ($related->isNotEmpty())
        <section class="mb-4" aria-labelledby="related-title">
            <h2 class="h4 mb-3" id="related-title">Sản phẩm liên quan</h2>
            <div class="row g-3 g-md-4">
                @foreach ($related as $item)
                    <div class="col-6 col-md-3"><x-shop.card :product="$item" /></div>
                @endforeach
            </div>
        </section>
    @endif
@endsection

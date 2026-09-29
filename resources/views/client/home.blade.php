@extends('layouts.client')

@section('title', 'Trang chủ')
@section('description', 'Mua sắm trực tuyến tại '.config('app.name').': sản phẩm chọn lọc, giá rõ ràng, giao hàng nhanh.')

@push('head')
    <x-seo :title="config('app.name')" :description="'Mua sắm trực tuyến tại '.config('app.name').': sản phẩm chọn lọc, giá rõ ràng, giao hàng nhanh.'" :canonical="route('home')" />
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => config('app.name'),
        'url' => route('home'),
        'potentialAction' => ['@type' => 'SearchAction', 'target' => route('products.index').'?q={search_term_string}', 'query-input' => 'required name=search_term_string'],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush

@section('content')
    @if ($banners->isNotEmpty())
        <section id="home-banners" class="carousel slide mb-5" data-bs-ride="false" aria-roledescription="carousel" aria-label="Ưu đãi nổi bật">
            <div class="carousel-inner rounded-4 overflow-hidden">
                @foreach ($banners as $banner)
                    <div class="carousel-item {{ $loop->first ? 'active' : '' }}" role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} / {{ $loop->count }}">
                        @php($img = '<img src="'.e(\App\Helpers\Media::url($banner->image)).'" alt="'.e($banner->title).'" class="d-block w-100 banner-img"'.($loop->first ? ' fetchpriority="high"' : ' loading="lazy"').'>')
                        @if ($banner->link)
                            <a href="{{ $banner->link }}" @if (str_starts_with($banner->link, 'http')) rel="noopener" @endif>{!! $img !!}</a>
                        @else
                            {!! $img !!}
                        @endif
                    </div>
                @endforeach
            </div>
            @if ($banners->count() > 1)
                <button class="carousel-control-prev" type="button" data-bs-target="#home-banners" data-bs-slide="prev"><span class="carousel-control-prev-icon" aria-hidden="true"></span><span class="visually-hidden">Ảnh trước</span></button>
                <button class="carousel-control-next" type="button" data-bs-target="#home-banners" data-bs-slide="next"><span class="carousel-control-next-icon" aria-hidden="true"></span><span class="visually-hidden">Ảnh sau</span></button>
            @endif
        </section>
    @else
    <section class="hero p-4 p-md-5 mb-5">
        <div class="col-lg-7">
            <p class="text-primary fw-medium mb-2">Chào mừng đến với {{ config('app.name') }}</p>
            <h1 class="display-5 mb-3">Sản phẩm chọn lọc, giá rõ ràng.</h1>
            <p class="lead text-body-secondary mb-4">Khám phá bộ sưu tập mới và những ưu đãi đang diễn ra.</p>
            <x-ui.button :href="route('products.index')" class="btn-lg">Xem tất cả sản phẩm</x-ui.button>
        </div>
    </section>
    @endif

    @if ($categories->isNotEmpty())
        <section class="mb-5" aria-labelledby="home-categories">
            <div class="d-flex justify-content-between align-items-baseline mb-3">
                <h2 id="home-categories" class="h4 mb-0">Danh mục</h2>
                <a href="{{ route('categories.index') }}">Xem tất cả</a>
            </div>
            <div class="row g-3">
                @foreach ($categories as $category)
                    <div class="col-6 col-md-4 col-lg-2">
                        <a href="{{ route('categories.show', $category) }}" class="category-tile">
                            <x-shop.image :path="$category->image" :alt="$category->name" :thumb="false" />
                            <div class="category-tile-name fw-medium mt-2 text-center">{{ $category->name }}</div>
                        </a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @foreach ([
        ['id' => 'home-featured', 'title' => 'Nổi bật', 'items' => $featured],
        ['id' => 'home-sale', 'title' => 'Đang giảm giá', 'items' => $onSale],
        ['id' => 'home-latest', 'title' => 'Mới về', 'items' => $latest],
    ] as $section)
        @if ($section['items']->isNotEmpty())
            <section class="mb-5" aria-labelledby="{{ $section['id'] }}">
                <div class="d-flex justify-content-between align-items-baseline mb-3">
                    <h2 id="{{ $section['id'] }}" class="h4 mb-0">{{ $section['title'] }}</h2>
                    <a href="{{ route('products.index') }}">Xem thêm</a>
                </div>
                <div class="row g-3 g-md-4">
                    @foreach ($section['items'] as $product)
                        <div class="col-6 col-md-4 col-lg-3"><x-shop.card :product="$product" /></div>
                    @endforeach
                </div>
            </section>
        @endif
    @endforeach

    @if ($featured->isEmpty() && $latest->isEmpty())
        <x-ui.empty-state icon="bag" title="Cửa hàng đang cập nhật sản phẩm" text="Vui lòng quay lại sau." />
    @endif
@endsection

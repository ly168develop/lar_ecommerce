@extends('layouts.client')

@section('title', 'Trang chủ')
@section('description', \App\Helpers\Settings::get('seo.description'))

@push('head')
    <x-seo :title="\App\Helpers\Settings::get('store.name')" :description="\App\Helpers\Settings::get('seo.description')" :canonical="route('home')" />
    <script type="application/ld+json">{!! json_encode([
        '@'.'context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => \App\Helpers\Settings::get('store.name'),
        'url' => route('home'),
        'potentialAction' => ['@type' => 'SearchAction', 'target' => route('products.index').'?q={search_term_string}', 'query-input' => 'required name=search_term_string'],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush

@php
    // Hardcoded until these have a data source: category-circle colours/icons, promo banners, blog teasers.
    $circleStyles = [['bi-person-standing', 'primary'], ['bi-person-standing-dress', 'danger'], ['bi-emoji-smile', 'success'], ['bi-handbag', 'warning'], ['bi-gem', 'info'], ['bi-stars', 'secondary']];
    $blog = [
        ['5 xu hướng thời trang nổi bật năm ' . date('Y'), '20/09/' . date('Y'), 'bi-stars', 'bg-primary'],
        ['Cách phối đồ mùa thu đẹp và ấn tượng', '15/09/' . date('Y'), 'bi-palette', 'bg-warning'],
        ['Bí quyết bảo quản áo bền đẹp', '10/09/' . date('Y'), 'bi-droplet', 'bg-success'],
    ];
@endphp

@section('content')
    {{-- Hero: uploaded banners when there are any, otherwise the default slide --}}
    <section id="home-banners" class="home-hero carousel slide mb-4" data-bs-ride="false" aria-roledescription="carousel" aria-label="Ưu đãi nổi bật">
        <div class="carousel-inner">
            @forelse ($banners as $banner)
                <div class="carousel-item {{ $loop->first ? 'active' : '' }}" role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} / {{ $loop->count }}">
                    @php($img = '<img src="'.e(\App\Helpers\Media::url($banner->image)).'" alt="'.e($banner->title).'" class="d-block w-100 banner-img"'.($loop->first ? ' fetchpriority="high"' : ' loading="lazy"').'>')
                    @if ($banner->link && ! $banner->show_caption)
                        <a href="{{ $banner->link }}" @if (str_starts_with($banner->link, 'http')) rel="noopener" @endif>{!! $img !!}</a>
                    @else
                        {!! $img !!}
                    @endif
                    @if ($banner->show_caption)
                        <div class="banner-caption">
                            <h2 class="hero-title mb-3">{{ $banner->title }}</h2>
                            @if ($banner->link)
                                <a href="{{ $banner->link }}" class="btn btn-primary btn-lg" @if (str_starts_with($banner->link, 'http')) rel="noopener" @endif>Mua ngay <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
                            @endif
                        </div>
                    @endif
                </div>
            @empty
                <div class="carousel-item active">
                    <div class="hero-slide px-4 px-md-5 py-4">
                        <div class="row align-items-center w-100 g-3">
                            <div class="col-md-7">
                                <p class="hero-eyebrow text-uppercase mb-2">Bộ sưu tập mới {{ date('Y') }}</p>
                                <h1 class="hero-title mb-3">Thời trang<br>lan tỏa phong cách</h1>
                                <p class="text-body-secondary mb-4">Khám phá những xu hướng mới nhất,<br class="d-none d-md-inline">đem đến vẻ đẹp và sự tự tin cho bạn mỗi ngày.</p>
                                <x-ui.button :href="route('products.index')" class="btn-lg">Mua ngay <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></x-ui.button>
                            </div>
                            <div class="col-md-5 d-none d-md-flex flex-column align-items-center">
                                <span class="hero-script">Be yourself, be stylish!</span>
                                <i class="bi bi-handbag hero-art" aria-hidden="true"></i>
                            </div>
                        </div>
                    </div>
                </div>
            @endforelse
        </div>
        @if ($banners->count() > 1)
            <button class="hero-nav prev" type="button" data-bs-target="#home-banners" data-bs-slide="prev"><i class="bi bi-chevron-left" aria-hidden="true"></i><span class="visually-hidden">Ảnh trước</span></button>
            <button class="hero-nav next" type="button" data-bs-target="#home-banners" data-bs-slide="next"><i class="bi bi-chevron-right" aria-hidden="true"></i><span class="visually-hidden">Ảnh sau</span></button>
        @endif
    </section>

    {{-- Category circles --}}
    @if ($categories->isNotEmpty())
        <section class="mb-4" aria-label="Danh mục nổi bật">
            <div class="row g-3">
                @foreach ($categories as $category)
                    @php([$icon, $tone] = $circleStyles[$loop->index % count($circleStyles)])
                    <div class="col-6 col-md-4 col-lg-2">
                        <a href="{{ route('categories.show', $category) }}" class="cat-circle">
                            <span class="cat-circle-icon bg-{{ $tone }}"><i class="bi {{ $icon }}" aria-hidden="true"></i></span>
                            <span>
                                <strong>{{ $category->name }}</strong>
                                <small>{{ \Illuminate\Support\Str::limit($category->children->pluck('name')->implode(', ') ?: 'Xem sản phẩm', 28) }}</small>
                            </span>
                        </a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Promo banners (hardcoded) --}}
    <section class="mb-4" aria-label="Khuyến mãi">
        <div class="row g-3">
            <div class="col-md-4">
                <a href="{{ route('products.index') }}" class="promo promo-sale">
                    <div class="promo-title text-danger">Sale</div>
                    <div class="small fw-bold">UP TO</div>
                    <div class="promo-big mb-2">50%</div>
                    <span class="btn btn-danger btn-sm">Mua ngay <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
                    <i class="bi bi-tags promo-art" aria-hidden="true"></i>
                </a>
            </div>
            <div class="col-md-4">
                <a href="{{ route('products.index') }}" class="promo promo-basic">
                    <div class="promo-title">Áo thun<br>Basic</div>
                    <div class="fw-bold my-2">Chỉ từ 99.000đ</div>
                    <span class="btn btn-primary btn-sm">Mua ngay <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
                    <i class="bi bi-person-standing promo-art" aria-hidden="true"></i>
                </a>
            </div>
            <div class="col-md-4">
                <a href="{{ route('products.index') }}" class="promo promo-shoes">
                    <div class="promo-title">Giày sneaker<br>Hot trend</div>
                    <div class="fw-bold my-2">Giảm đến 30%</div>
                    <span class="btn btn-warning btn-sm text-white">Mua ngay <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
                    <i class="bi bi-lightning-charge promo-art" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </section>

    {{-- Sale + featured --}}
    @if ($onSale->isNotEmpty() || $featured->isNotEmpty())
        <div class="row g-3 mb-4">
            @foreach ([
                ['id' => 'home-sale', 'title' => 'Sản phẩm SALE', 'icon' => 'bi-fire text-danger', 'items' => $onSale],
                ['id' => 'home-featured', 'title' => 'Sản phẩm nổi bật', 'icon' => 'bi-star-fill text-warning', 'items' => $featured],
            ] as $block)
                @if ($block['items']->isNotEmpty())
                    <section class="col-lg-6" aria-labelledby="{{ $block['id'] }}">
                        <div class="section-head">
                            <h2 id="{{ $block['id'] }}"><i class="bi {{ $block['icon'] }}" aria-hidden="true"></i>{{ $block['title'] }}</h2>
                            <a href="{{ route('products.index') }}">Xem tất cả <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                        </div>
                        <div class="row row-cols-2 row-cols-md-4 g-2">
                            @foreach ($block['items'] as $product)
                                <div class="col"><x-shop.tile :product="$product" /></div>
                            @endforeach
                        </div>
                    </section>
                @endif
            @endforeach
        </div>
    @endif

    {{-- Best sellers + side banner --}}
    @if ($bestSellers->isNotEmpty())
        <section class="mb-4" aria-labelledby="home-best">
            <div class="section-head">
                <h2 id="home-best"><i class="bi bi-trophy-fill text-warning" aria-hidden="true"></i>Sản phẩm bán chạy</h2>
                <a href="{{ route('products.index') }}">Xem tất cả <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
            <div class="row g-3">
                <div class="col-lg-9">
                    <div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-2">
                        @foreach ($bestSellers as $product)
                            <div class="col"><x-shop.tile :product="$product" :rank="$loop->iteration" /></div>
                        @endforeach
                    </div>
                </div>
                <div class="col-lg-3">
                    <a href="{{ route('products.index') }}" class="promo promo-side d-flex flex-column justify-content-center">
                        <div class="promo-title">Phong cách<br>cho mọi<br>cá tính</div>
                        <span class="btn btn-light btn-sm mt-3 align-self-start text-primary">Khám phá <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
                        <i class="bi bi-person-standing promo-art" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </section>
    @endif

    {{-- Popular categories --}}
    @if ($popularCategories->isNotEmpty())
        <section class="mb-4" aria-labelledby="home-categories">
            <div class="section-head">
                <h2 id="home-categories"><i class="bi bi-grid text-primary" aria-hidden="true"></i>Danh mục sản phẩm</h2>
                <a href="{{ route('categories.index') }}">Xem tất cả danh mục <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
            <div class="row row-cols-2 row-cols-md-4 row-cols-lg-8 g-2">
                @foreach ($popularCategories as $category)
                    <div class="col">
                        <a href="{{ route('categories.show', $category) }}" class="cat-card">
                            <x-shop.image :path="$category->image" :alt="$category->name" :thumb="false" />
                            <strong>{{ $category->name }}</strong>
                            <small>{{ $category->products_count }} sản phẩm</small>
                        </a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Reviews (real, approved) + blog (hardcoded) --}}
    <div class="row g-4 mb-4">
        @if ($reviews->isNotEmpty())
            <section class="col-lg-6" aria-labelledby="home-reviews">
                <div class="section-head">
                    <h2 id="home-reviews"><i class="bi bi-chat-quote-fill text-primary" aria-hidden="true"></i>Đánh giá khách hàng</h2>
                </div>
                <div class="row row-cols-1 row-cols-md-3 g-2">
                    @foreach ($reviews as $review)
                        <div class="col">
                            <div class="review-card">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($review->displayName(), 0, 1)) }}</span>
                                    <div>
                                        <strong>{{ $review->displayName() }}</strong>
                                        <div><x-shop.stars :value="$review->rating" class="small" /></div>
                                    </div>
                                </div>
                                <p class="mb-2">{{ \Illuminate\Support\Str::limit($review->body ?: $review->title, 90) }}</p>
                                <a href="{{ route('products.show', $review->product) }}" class="small text-body-secondary text-decoration-none">{{ $review->product->name }} · {{ $review->created_at->format('d/m/Y') }}</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="{{ $reviews->isNotEmpty() ? 'col-lg-6' : 'col-12' }}" id="home-blog" aria-labelledby="home-blog-title">
            <div class="section-head">
                <h2 id="home-blog-title"><i class="bi bi-newspaper text-primary" aria-hidden="true"></i>Tin tức &amp; Blog</h2>
            </div>
            <div class="row row-cols-1 row-cols-md-3 g-2">
                @foreach ($blog as [$title, $date, $icon, $color])
                    <div class="col">
                        <div class="blog-card">
                            <div class="blog-thumb {{ $color }}"><i class="bi {{ $icon }}" aria-hidden="true"></i></div>
                            <div class="p-2">
                                <strong class="d-block">{{ $title }}</strong>
                                <span class="text-body-secondary">{{ $date }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    {{-- Newsletter (hardcoded, not wired to a mailing list yet) --}}
    <section class="newsletter mb-2" aria-labelledby="home-newsletter">
        <div class="row align-items-center g-3">
            <div class="col-lg-6 d-flex align-items-center gap-3">
                <i class="bi bi-envelope-paper fs-1 text-primary" aria-hidden="true"></i>
                <div>
                    <h2 id="home-newsletter" class="h6 mb-0">Đăng ký nhận ưu đãi</h2>
                    <small class="text-body-secondary">Nhận ngay mã giảm giá và tin tức thời trang mới nhất!</small>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="input-group">
                    <label for="newsletter-email" class="visually-hidden">Email của bạn</label>
                    <input id="newsletter-email" type="email" class="form-control" placeholder="Nhập email của bạn…" autocomplete="email">
                    <button type="button" class="btn btn-primary">Đăng ký</button>
                </div>
            </div>
        </div>
    </section>

    @if ($featured->isEmpty() && $latest->isEmpty())
        <x-ui.empty-state icon="bag" title="Cửa hàng đang cập nhật sản phẩm" text="Vui lòng quay lại sau." />
    @endif
@endsection

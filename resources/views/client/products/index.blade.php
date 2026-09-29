@extends('layouts.client')

@php
    $heading = $category?->name ?? (filled($filters['q'] ?? null) ? 'Kết quả cho “'.$filters['q'].'”' : 'Tất cả sản phẩm');
    $pageTitle = $category?->seo_title ?: $heading;
    $pageDescription = $category?->seo_description ?: $category?->description ?: 'Danh sách sản phẩm tại '.config('app.name').'.';
    $baseUrl = $category ? route('categories.show', $category) : route('products.index');
    $activeFilters = collect($filters)->only(['brand_id', 'min_price', 'max_price'])->filter(fn ($v) => filled($v))->count() + (($filters['in_stock'] ?? false) ? 1 : 0);
@endphp

@section('title', $pageTitle)
@section('description', $pageDescription)

@push('head')
    {{-- Filtered/searched/sorted views point search engines at the clean listing; only pagination is kept. --}}
    <x-seo :title="$pageTitle" :description="$pageDescription" :canonical="$baseUrl.($products->currentPage() > 1 ? '?page='.$products->currentPage() : '')" :image="\App\Helpers\Media::url($category?->image)" />
    @if ($category)
        <x-seo.breadcrumbs :items="[['Trang chủ', route('home')], ['Sản phẩm', route('products.index')], ...collect($trail)->map(fn ($c) => [$c->name, route('categories.show', $c)])->all()]" />
    @endif
    @if ($activeFilters || filled($filters['q'] ?? null) || filled($filters['sort'] ?? null))
        <meta name="robots" content="noindex,follow">
    @endif
@endpush

@section('content')
    <nav aria-label="Đường dẫn">
        <ol class="breadcrumb mb-3">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Trang chủ</a></li>
            @if ($category)
                <li class="breadcrumb-item"><a href="{{ route('products.index') }}">Sản phẩm</a></li>
                @foreach ($trail as $node)
                    @if ($loop->last)
                        <li class="breadcrumb-item active" aria-current="page">{{ $node->name }}</li>
                    @else
                        <li class="breadcrumb-item"><a href="{{ route('categories.show', $node) }}">{{ $node->name }}</a></li>
                    @endif
                @endforeach
            @else
                <li class="breadcrumb-item active" aria-current="page">Sản phẩm</li>
            @endif
        </ol>
    </nav>

    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
        <div>
            <h1 class="h3 mb-1">{{ $heading }}</h1>
            <p class="text-body-secondary mb-0" aria-live="polite">{{ number_format($products->total()) }} sản phẩm</p>
        </div>
        <button class="btn btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#filters" aria-controls="filters">
            <i class="bi bi-sliders me-1" aria-hidden="true"></i>Bộ lọc @if ($activeFilters)<span class="badge text-bg-primary">{{ $activeFilters }}</span>@endif
        </button>
    </div>

    @if ($category && $category->description)
        <p class="text-body-secondary">{{ $category->description }}</p>
    @endif

    @if ($children->isNotEmpty())
        <div class="d-flex flex-wrap gap-2 mb-3" role="list" aria-label="Danh mục con">
            @foreach ($children as $child)
                <a href="{{ route('categories.show', $child) }}" class="btn btn-sm btn-outline-secondary rounded-pill" role="listitem">{{ $child->name }}</a>
            @endforeach
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-3">
            <div class="offcanvas-lg offcanvas-start" tabindex="-1" id="filters" aria-labelledby="filters-title">
                <div class="offcanvas-header">
                    <h2 class="offcanvas-title h5" id="filters-title">Bộ lọc</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#filters" aria-label="Đóng"></button>
                </div>
                <div class="offcanvas-body d-block">
                    <form method="GET" action="{{ $baseUrl }}" class="filter-panel" data-no-loading>
                        @if (filled($filters['q'] ?? null))<input type="hidden" name="q" value="{{ $filters['q'] }}">@endif
                        @if (filled($filters['sort'] ?? null))<input type="hidden" name="sort" value="{{ $filters['sort'] }}">@endif

                        <div class="mb-3">
                            <label for="f-brand" class="form-label">Thương hiệu</label>
                            <select id="f-brand" name="brand_id" class="form-select">
                                <option value="">Tất cả</option>
                                @foreach ($brands as $brand)
                                    <option value="{{ $brand->id }}" @selected((int) ($filters['brand_id'] ?? 0) === $brand->id)>{{ $brand->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <fieldset class="mb-3">
                            <legend class="form-label fs-6">Khoảng giá (₫)</legend>
                            <div class="d-flex gap-2">
                                <div class="flex-fill">
                                    <label for="f-min" class="visually-hidden">Giá từ</label>
                                    <input id="f-min" name="min_price" type="number" min="0" inputmode="numeric" class="form-control" placeholder="Từ" value="{{ $filters['min_price'] ?? '' }}">
                                </div>
                                <div class="flex-fill">
                                    <label for="f-max" class="visually-hidden">Giá đến</label>
                                    <input id="f-max" name="max_price" type="number" min="0" inputmode="numeric" class="form-control" placeholder="Đến" value="{{ $filters['max_price'] ?? '' }}">
                                </div>
                            </div>
                        </fieldset>

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="in_stock" value="1" id="f-stock" @checked($filters['in_stock'] ?? false)>
                            <label class="form-check-label" for="f-stock">Chỉ hiện sản phẩm còn hàng</label>
                        </div>

                        <div class="d-flex gap-2">
                            <x-ui.button class="flex-fill">Áp dụng</x-ui.button>
                            @if ($activeFilters)
                                <x-ui.button variant="outline-secondary" :href="$baseUrl.(filled($filters['q'] ?? null) ? '?q='.urlencode($filters['q']) : '')">Xoá lọc</x-ui.button>
                            @endif
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-9">
            <form method="GET" action="{{ $baseUrl }}" class="d-flex justify-content-end align-items-center gap-2 mb-3" data-no-loading>
                @foreach (['q', 'brand_id', 'min_price', 'max_price'] as $keep)
                    @if (filled($filters[$keep] ?? null))<input type="hidden" name="{{ $keep }}" value="{{ $filters[$keep] }}">@endif
                @endforeach
                @if ($filters['in_stock'] ?? false)<input type="hidden" name="in_stock" value="1">@endif
                <label for="sort" class="small text-body-secondary mb-0">Sắp xếp</label>
                <select id="sort" name="sort" class="form-select w-auto" onchange="this.form.submit()">
                    @foreach ($sorts as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['sort'] ?? 'newest') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <noscript><button class="btn btn-outline-secondary" type="submit">Áp dụng</button></noscript>
            </form>

            @if ($products->isEmpty())
                <x-ui.empty-state icon="search" title="Không tìm thấy sản phẩm phù hợp" text="Hãy thử từ khoá khác hoặc bỏ bớt bộ lọc.">
                    <x-ui.button variant="outline-secondary" :href="route('products.index')">Xem tất cả sản phẩm</x-ui.button>
                </x-ui.empty-state>
            @else
                <div class="row g-3 g-md-4">
                    @foreach ($products as $product)
                        <div class="col-6 col-md-4"><x-shop.card :product="$product" :wishlisted="in_array($product->id, $wishlisted)" /></div>
                    @endforeach
                </div>
                <div class="mt-4">{{ $products->links() }}</div>
            @endif
        </div>
    </div>
@endsection

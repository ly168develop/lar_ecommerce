@extends('layouts.admin')

@section('title', 'Sản phẩm')
@section('heading', 'Sản phẩm')

@section('breadcrumb')
    <x-ui.breadcrumb :items="['Tổng quan' => route('admin.dashboard'), 'Sản phẩm' => null]" />
@endsection

@section('content')
    @php($trashed = $filters['trashed'])
    <x-ui.tabs :items="[
        ['label' => 'Đang dùng', 'href' => route('admin.products.index'), 'active' => ! $trashed],
        ['label' => 'Đã xoá', 'href' => route('admin.products.index', ['trashed' => 1]), 'active' => $trashed],
    ]" />

    <x-ui.card flush>
        <x-slot:actions>
            @can('products.create')
                <x-ui.button :href="route('admin.products.create')" class="btn-sm"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Thêm sản phẩm</x-ui.button>
            @endcan
        </x-slot:actions>
        <x-slot:footer>{{ $products->links() }}</x-slot:footer>

        <form method="GET" class="row g-2 m-0 p-3 border-bottom" role="search" data-no-loading>
            @if ($trashed)<input type="hidden" name="trashed" value="1">@endif
            <div class="col-md-4">
                <label for="q" class="visually-hidden">Tìm kiếm</label>
                <input id="q" name="q" type="search" class="form-control" placeholder="Tên hoặc SKU…" value="{{ $filters['q'] ?? '' }}">
            </div>
            <div class="col-6 col-md-3">
                <label for="category_id" class="visually-hidden">Danh mục</label>
                <select id="category_id" name="category_id" class="form-select">
                    <option value="">Mọi danh mục</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((int) ($filters['category_id'] ?? 0) === $category->id)>{{ str_repeat('— ', $category->depth - 1) }}{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="brand_id" class="visually-hidden">Thương hiệu</label>
                <select id="brand_id" name="brand_id" class="form-select">
                    <option value="">Mọi thương hiệu</option>
                    @foreach ($brands as $brand)
                        <option value="{{ $brand->id }}" @selected((int) ($filters['brand_id'] ?? 0) === $brand->id)>{{ $brand->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="status" class="visually-hidden">Trạng thái</label>
                <select id="status" name="status" class="form-select">
                    <option value="">Mọi trạng thái</option>
                    @foreach (\App\Enums\ProductStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-1 d-grid"><button class="btn btn-outline-secondary" type="submit">Lọc</button></div>
        </form>

        @if ($products->isEmpty())
            <x-ui.empty-state icon="box-seam" :title="$trashed ? 'Không có sản phẩm đã xoá' : 'Không tìm thấy sản phẩm'" :text="$trashed ? null : 'Thử đổi bộ lọc hoặc thêm sản phẩm mới.'">
                <x-ui.button variant="outline-secondary" :href="route('admin.products.index')" class="btn-sm">Xoá bộ lọc</x-ui.button>
            </x-ui.empty-state>
        @else
            <x-ui.table caption="Danh sách sản phẩm">
                <x-slot:head>
                    <th scope="col">Sản phẩm</th><th scope="col" class="d-none d-lg-table-cell">Danh mục</th>
                    <th scope="col" class="text-end">Giá</th><th scope="col" class="text-end">Tồn</th>
                    <th scope="col">Trạng thái</th><th scope="col"><span class="visually-hidden">Thao tác</span></th>
                </x-slot:head>
                @foreach ($products as $product)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                @if ($product->primaryImage)
                                    <img src="{{ \App\Helpers\Media::url($product->primaryImage->path, true) }}" alt="" class="thumb" loading="lazy" width="48" height="48">
                                @else
                                    <span class="thumb d-inline-flex align-items-center justify-content-center text-body-tertiary" aria-hidden="true"><i class="bi bi-image"></i></span>
                                @endif
                                <div>
                                    <div class="fw-medium">{{ $product->name }} @if ($product->is_featured)<i class="bi bi-star-fill text-warning" title="Nổi bật"></i>@endif</div>
                                    <div class="small text-body-secondary">{{ $product->sku }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="d-none d-lg-table-cell">{{ $product->category?->name }}</td>
                        <td class="text-end text-nowrap">
                            @if ($product->isOnSale())
                                <div>{{ \App\Helpers\Money::format($product->sale_price) }}</div>
                                <div class="small text-body-secondary text-decoration-line-through">{{ \App\Helpers\Money::format($product->price) }}</div>
                            @else
                                {{ \App\Helpers\Money::format($product->price) }}
                            @endif
                        </td>
                        <td class="text-end">{{ number_format($product->availableStock()) }}</td>
                        <td><x-ui.badge :color="$product->status->color()">{{ $product->status->label() }}</x-ui.badge></td>
                        <td class="text-end text-nowrap">
                            @if ($trashed)
                                @can('products.restore')
                                    <form method="POST" action="{{ route('admin.products.restore', $product) }}" class="d-inline">@csrf
                                        <button class="btn btn-sm btn-outline-secondary" type="submit">Khôi phục</button>
                                    </form>
                                @endcan
                            @else
                                @can('products.update')
                                    <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-sm btn-outline-secondary">Sửa</a>
                                @endcan
                                @can('products.delete')
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-confirm
                                            data-action="{{ route('admin.products.destroy', $product) }}" data-method="DELETE"
                                            data-message="Xoá sản phẩm “{{ $product->name }}”? Bạn có thể khôi phục lại sau." data-confirm-label="Xoá">Xoá</button>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
@endsection

@extends('layouts.admin')

@section('title', $product->name)
@section('heading', $product->name)

@section('breadcrumb')
    <x-ui.breadcrumb :items="['Tổng quan' => route('admin.dashboard'), 'Sản phẩm' => route('admin.products.index'), $product->name => null]" />
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.products.update', $product) }}" novalidate>
        @csrf
        @method('PUT')
        @include('admin.products._form')
        <div class="mt-3"><x-ui.button>Lưu thay đổi</x-ui.button></div>
    </form>

    {{-- Images --}}
    <x-ui.card title="Ảnh sản phẩm" class="mt-4">
        @if ($errors->images->any())
            <x-ui.alert type="danger"><ul class="mb-0">@foreach ($errors->images->all() as $message)<li>{{ $message }}</li>@endforeach</ul></x-ui.alert>
        @endif

        @if ($product->images->isEmpty())
            <x-ui.empty-state icon="images" title="Chưa có ảnh" text="Ảnh đầu tiên sẽ là ảnh đại diện." />
        @else
            <div class="row g-3 mb-3">
                @foreach ($product->images as $image)
                    <div class="col-6 col-md-4 col-xl-3">
                        <img src="{{ \App\Helpers\Media::url($image->path, true) }}" alt="{{ $image->alt }}" class="thumb-lg" loading="lazy">
                        <form method="POST" action="{{ route('admin.products.images.update', [$product, $image]) }}" class="mt-2" data-no-loading>
                            @csrf @method('PATCH')
                            <label for="alt-{{ $image->id }}" class="visually-hidden">Mô tả ảnh {{ $loop->iteration }}</label>
                            <div class="input-group input-group-sm">
                                <input id="alt-{{ $image->id }}" name="alt" type="text" class="form-control" value="{{ $image->alt }}" maxlength="255" placeholder="Mô tả ảnh (alt)…">
                                <button class="btn btn-outline-secondary" type="submit" aria-label="Lưu mô tả ảnh {{ $loop->iteration }}"><i class="bi bi-check2" aria-hidden="true"></i></button>
                            </div>
                        </form>
                        <div class="d-flex justify-content-between align-items-center mt-2 gap-1">
                            <div class="btn-group btn-group-sm" role="group" aria-label="Thứ tự ảnh {{ $loop->iteration }}">
                                @foreach (['up' => ['chevron-left', 'Chuyển lên trước'], 'down' => ['chevron-right', 'Chuyển ra sau']] as $dir => [$icon, $label])
                                    <form method="POST" action="{{ route('admin.products.images.move', [$product, $image]) }}" data-no-loading>@csrf @method('PATCH')
                                        <input type="hidden" name="direction" value="{{ $dir }}">
                                        <button type="submit" class="btn btn-outline-secondary" aria-label="{{ $label }}" @disabled(($dir === 'up' && $loop->parent->first) || ($dir === 'down' && $loop->parent->last))><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></button>
                                    </form>
                                @endforeach
                            </div>
                            @if ($image->is_primary)
                                <x-ui.badge color="primary">Ảnh đại diện</x-ui.badge>
                            @else
                                <form method="POST" action="{{ route('admin.products.images.primary', [$product, $image]) }}">@csrf @method('PATCH')
                                    <button class="btn btn-sm btn-outline-secondary" type="submit">Đặt làm đại diện</button>
                                </form>
                            @endif
                            <button type="button" class="btn btn-sm btn-outline-danger" data-confirm aria-label="Xoá ảnh"
                                    data-action="{{ route('admin.products.images.destroy', [$product, $image]) }}" data-method="DELETE"
                                    data-message="Xoá ảnh này?" data-confirm-label="Xoá ảnh"><i class="bi bi-trash" aria-hidden="true"></i></button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('admin.products.images.store', $product) }}" enctype="multipart/form-data" >
            @csrf
            @php $imagesInvalid = $errors->has('images') || $errors->has('images.*'); @endphp
            <label for="images" class="form-label">Tải ảnh lên</label>
            <div class="input-group">
                <input id="images" name="images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple
                       class="form-control @if ($imagesInvalid) is-invalid @endif" aria-describedby="images-hint"
                       @if ($imagesInvalid) aria-invalid="true" @endif>
                <x-ui.button>Tải lên</x-ui.button>
                @if ($imagesInvalid)
                    <div class="invalid-feedback">{{ collect($errors->get('images'))->merge(collect($errors->get('images.*'))->flatten())->first() }}</div>
                @endif
            </div>
            <div id="images-hint" class="form-text">Tối đa {{ config('shop.image.max_per_product') }} ảnh mỗi sản phẩm, mỗi ảnh ≤ 2MB (JPG, PNG, WebP).</div>
        </form>
    </x-ui.card>

    {{-- Variants & stock --}}
    <x-ui.card title="Biến thể & tồn kho" class="mt-4">
        @if ($errors->variant->any())
            <x-ui.alert type="danger"><ul class="mb-0">@foreach ($errors->variant->all() as $message)<li>{{ $message }}</li>@endforeach</ul></x-ui.alert>
        @endif

        @if ($product->has_variants)
            <div class="vstack gap-2 mb-4">
                @foreach ($product->variants as $variant)
                    @php($vid = 'v'.$variant->id)
                    <details class="border rounded-3 p-3">
                        <summary class="d-flex justify-content-between align-items-center gap-3">
                            <span>
                                <span class="fw-medium">{{ $variant->name }}</span>
                                <span class="small text-body-secondary ms-2">{{ $variant->sku }}</span>
                                @unless ($variant->is_active)<x-ui.badge>Ẩn</x-ui.badge>@endunless
                            </span>
                            <span class="small text-body-secondary text-nowrap">
                                {{ \App\Helpers\Money::format($variant->price ?? $product->price) }}
                                · Tồn: {{ $variant->inventory?->available() ?? 0 }}
                            </span>
                        </summary>
                        <form method="POST" action="{{ route('admin.products.variants.update', [$product, $variant]) }}" class="mt-3" novalidate>
                            @csrf @method('PUT')
                            <div class="row">
                                <div class="col-md-6"><x-ui.input name="variant[name]" :id="$vid.'-name'" :old="false" label="Tên biến thể" :value="$variant->name" required /></div>
                                <div class="col-md-6"><x-ui.input name="variant[sku]" :id="$vid.'-sku'" :old="false" label="SKU" :value="$variant->sku" required /></div>
                                <div class="col-12"><x-ui.input name="variant[options_text]" :id="$vid.'-options'" :old="false" label="Thuộc tính" :value="\App\Support\VariantOptions::format($variant->options)" hint="Dạng “Tên: Giá trị”, cách nhau bằng dấu ;" required /></div>
                                <div class="col-md-6"><x-ui.input name="variant[price]" type="number" :id="$vid.'-price'" :old="false" label="Giá riêng" :value="$variant->price" min="0" hint="Để trống: dùng giá sản phẩm." /></div>
                                <div class="col-md-6"><x-ui.input name="variant[sale_price]" type="number" :id="$vid.'-sale'" :old="false" label="Giá khuyến mãi" :value="$variant->sale_price" min="0" /></div>
                            </div>
                            <input type="hidden" name="variant[is_active]" value="0">
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="variant[is_active]" value="1" id="{{ $vid }}-active" @checked($variant->is_active)>
                                <label class="form-check-label" for="{{ $vid }}-active">Đang bán</label>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <x-ui.button>Lưu biến thể</x-ui.button>
                                @if ($variant->inventory)
                                    <a class="btn btn-outline-secondary" href="{{ route('admin.inventory.show', $variant->inventory) }}">Quản lý tồn kho</a>
                                @endif
                                <button type="button" class="btn btn-outline-danger ms-auto" data-confirm
                                        data-action="{{ route('admin.products.variants.destroy', [$product, $variant]) }}" data-method="DELETE"
                                        data-message="Xoá biến thể “{{ $variant->name }}”?" data-confirm-label="Xoá biến thể">Xoá</button>
                            </div>
                        </form>
                    </details>
                @endforeach
            </div>
        @else
            @php($inventory = $product->inventories->firstWhere('variant_id', null))
            <p class="mb-3">
                Tồn kho sản phẩm: <strong>{{ $inventory?->available() ?? 0 }}</strong>
                @if ($inventory)
                    · <a href="{{ route('admin.inventory.show', $inventory) }}">Quản lý tồn kho</a>
                @endif
            </p>
        @endif

        <h3 class="h6">Thêm biến thể</h3>
        <form method="POST" action="{{ route('admin.products.variants.store', $product) }}" novalidate>
            @csrf
            <div class="row">
                <div class="col-md-4"><x-ui.input name="variant[name]" id="nv-name" label="Tên biến thể" placeholder="VD: Áo M - Đỏ" required /></div>
                <div class="col-md-4"><x-ui.input name="variant[sku]" id="nv-sku" label="SKU" required /></div>
                <div class="col-md-4"><x-ui.input name="variant[stock]" type="number" id="nv-stock" label="Tồn kho ban đầu" :value="0" min="0" /></div>
                <div class="col-12"><x-ui.input name="variant[options_text]" id="nv-options" label="Thuộc tính" placeholder="Size: M; Màu: Đỏ" hint="Dạng “Tên: Giá trị”, cách nhau bằng dấu ;" required /></div>
                <div class="col-md-6"><x-ui.input name="variant[price]" type="number" id="nv-price" label="Giá riêng" min="0" hint="Để trống: dùng giá sản phẩm." /></div>
                <div class="col-md-6"><x-ui.input name="variant[sale_price]" type="number" id="nv-sale" label="Giá khuyến mãi" min="0" /></div>
            </div>
            <input type="hidden" name="variant[is_active]" value="1">
            <x-ui.button variant="outline-primary">Thêm biến thể</x-ui.button>
        </form>
    </x-ui.card>
@endsection

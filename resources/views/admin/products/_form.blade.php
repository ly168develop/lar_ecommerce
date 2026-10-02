@php
    $editing = isset($product);
    $dt = fn ($value) => $value?->format('Y-m-d\TH:i');
@endphp

<div class="row g-3">
    <div class="col-lg-8">
        <x-ui.card title="Thông tin cơ bản">
            <x-ui.input name="name" label="Tên sản phẩm" autocomplete="off" :value="$product->name ?? null" required />
            <div class="row">
                <div class="col-md-6"><x-ui.input name="sku" label="SKU" :value="$product->sku ?? null" required /></div>
                <div class="col-md-6"><x-ui.input name="slug" label="Slug (URL)" :value="$product->slug ?? null" hint="Để trống để tự tạo từ tên." /></div>
            </div>
            <x-ui.textarea name="short_description" label="Mô tả ngắn" :value="$product->short_description ?? null" rows="2" hint="Tối đa 500 ký tự." />
            <x-ui.textarea name="description" label="Mô tả chi tiết" :value="$product->description ?? null" rows="8" hint="Văn bản thuần; xuống dòng được giữ nguyên." />
        </x-ui.card>

        <x-ui.card title="Giá (VND)" class="mt-3">
            <div class="row">
                <div class="col-md-4"><x-ui.input name="price" type="number" label="Giá gốc" :value="$product->price ?? null" min="0" inputmode="numeric" required /></div>
                <div class="col-md-4"><x-ui.input name="sale_price" type="number" label="Giá khuyến mãi" :value="$product->sale_price ?? null" min="0" inputmode="numeric" hint="Phải nhỏ hơn giá gốc." /></div>
                <div class="col-md-4"><x-ui.input name="cost_price" type="number" label="Giá vốn" :value="$product->cost_price ?? null" min="0" inputmode="numeric" hint="Chỉ nội bộ." /></div>
            </div>
            <div class="row">
                <div class="col-md-6"><x-ui.input name="sale_starts_at" type="datetime-local" label="Bắt đầu khuyến mãi" :value="$dt($product->sale_starts_at ?? null)" hint="Để trống: áp dụng ngay." /></div>
                <div class="col-md-6"><x-ui.input name="sale_ends_at" type="datetime-local" label="Kết thúc khuyến mãi" :value="$dt($product->sale_ends_at ?? null)" hint="Để trống: không giới hạn." /></div>
            </div>
        </x-ui.card>

        <x-ui.card title="SEO" class="mt-3">
            <x-ui.input name="seo_title" label="Tiêu đề SEO" :value="$product->seo_title ?? null" />
            <x-ui.textarea name="seo_description" label="Mô tả SEO" :value="$product->seo_description ?? null" rows="2" hint="Tối đa 320 ký tự." />
        </x-ui.card>
    </div>

    <div class="col-lg-4">
        <x-ui.card title="Phân loại">
            <x-ui.select name="status" label="Trạng thái" required>
                @foreach (\App\Enums\ProductStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(old('status', ($product->status ?? \App\Enums\ProductStatus::Draft)->value) === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select name="category_id" label="Danh mục" placeholder="— Chọn danh mục —" required>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((int) old('category_id', $product->category_id ?? 0) === $category->id)>{{ str_repeat('— ', $category->depth - 1) }}{{ $category->name }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.select name="brand_id" label="Thương hiệu" placeholder="— Không có —">
                @foreach ($brands as $brand)
                    <option value="{{ $brand->id }}" @selected((int) old('brand_id', $product->brand_id ?? 0) === $brand->id)>{{ $brand->name }}</option>
                @endforeach
            </x-ui.select>
            <input type="hidden" name="is_featured" value="0">
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="is_featured" @checked(old('is_featured', $product->is_featured ?? false))>
                <label class="form-check-label" for="is_featured">Sản phẩm nổi bật</label>
            </div>
        </x-ui.card>

        @unless ($editing)
            <x-ui.card title="Tồn kho ban đầu" class="mt-3">
                <x-ui.input name="stock" type="number" label="Số lượng" :value="0" min="0" inputmode="numeric" hint="Có thể thêm biến thể (mỗi biến thể có tồn kho riêng) sau khi tạo." />
            </x-ui.card>
        @endunless
    </div>
</div>

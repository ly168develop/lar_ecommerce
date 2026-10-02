@php($editing = isset($category))

<div class="row g-3">
    <div class="col-lg-8">
        <x-ui.card title="Thông tin">
            <x-ui.input name="name" label="Tên danh mục" autocomplete="off" :value="$category->name ?? null" required />
            <x-ui.input name="slug" label="Slug (URL)" :value="$category->slug ?? null" hint="Để trống để tự tạo từ tên." />
            <x-ui.select name="parent_id" label="Danh mục cha" placeholder="— Không có (cấp gốc) —"
                         :hint="'Tối đa '.config('shop.category_max_depth').' cấp.'">
                @foreach ($parents as $parent)
                    <option value="{{ $parent->id }}" @selected((int) old('parent_id', $category->parent_id ?? 0) === $parent->id)>
                        {{ str_repeat('— ', $parent->depth - 1) }}{{ $parent->name }}
                    </option>
                @endforeach
            </x-ui.select>
            <x-ui.textarea name="description" label="Mô tả" :value="$category->description ?? null" />
        </x-ui.card>
        <x-ui.card title="SEO" class="mt-3">
            <x-ui.input name="seo_title" label="Tiêu đề SEO" :value="$category->seo_title ?? null" />
            <x-ui.textarea name="seo_description" label="Mô tả SEO" :value="$category->seo_description ?? null" rows="2" hint="Tối đa 320 ký tự." />
        </x-ui.card>
    </div>
    <div class="col-lg-4">
        <x-ui.card title="Hiển thị">
            <x-ui.select name="status" label="Trạng thái" required>
                @foreach (\App\Enums\ActiveStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(old('status', ($category->status ?? \App\Enums\ActiveStatus::Active)->value) === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.input name="sort_order" type="number" label="Thứ tự" :value="$category->sort_order ?? 0" min="0" inputmode="numeric" />
            @if ($editing && $category->image)
                <img src="{{ \App\Helpers\Media::url($category->image) }}" alt="Ảnh danh mục" class="thumb-lg mb-2">
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="remove_image" value="1" id="remove_image">
                    <label class="form-check-label" for="remove_image">Xoá ảnh hiện tại</label>
                </div>
            @endif
            <x-ui.file name="image" label="Ảnh danh mục" hint="JPG, PNG hoặc WebP, tối đa 2MB." />
        </x-ui.card>
    </div>
</div>

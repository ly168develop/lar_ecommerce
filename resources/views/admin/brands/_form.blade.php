@php($editing = isset($brand))

<div class="row g-3">
    <div class="col-lg-8">
        <x-ui.card title="Thông tin">
            <x-ui.input name="name" label="Tên thương hiệu" autocomplete="off" :value="$brand->name ?? null" required />
            <x-ui.input name="slug" label="Slug (URL)" :value="$brand->slug ?? null" hint="Để trống để tự tạo từ tên." />
            <x-ui.textarea name="description" label="Mô tả" :value="$brand->description ?? null" />
        </x-ui.card>
        <x-ui.card title="SEO" class="mt-3">
            <x-ui.input name="seo_title" label="Tiêu đề SEO" :value="$brand->seo_title ?? null" />
            <x-ui.textarea name="seo_description" label="Mô tả SEO" :value="$brand->seo_description ?? null" rows="2" hint="Tối đa 320 ký tự." />
        </x-ui.card>
    </div>
    <div class="col-lg-4">
        <x-ui.card title="Hiển thị">
            <x-ui.select name="status" label="Trạng thái" required>
                @foreach (\App\Enums\ActiveStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(old('status', ($brand->status ?? \App\Enums\ActiveStatus::Active)->value) === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </x-ui.select>
            @if ($editing && $brand->logo)
                <img src="{{ \App\Helpers\Media::url($brand->logo) }}" alt="Logo thương hiệu" class="thumb-lg mb-2">
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="remove_logo">
                    <label class="form-check-label" for="remove_logo">Xoá logo hiện tại</label>
                </div>
            @endif
            <x-ui.file name="logo" label="Logo" hint="JPG, PNG hoặc WebP, tối đa 2MB." />
        </x-ui.card>
    </div>
</div>

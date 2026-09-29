@php($dt = fn ($value) => $value?->format('Y-m-d\TH:i'))
<div class="row g-3">
    <div class="col-lg-8">
        <x-ui.card title="Nội dung">
            <x-ui.input name="title" label="Tiêu đề" :value="$banner->title ?? null" hint="Dùng làm văn bản thay thế của ảnh." required />
            <x-ui.input name="link" label="Liên kết" :value="$banner->link ?? null" hint="VD: /categories/thoi-trang hoặc https://… (để trống nếu không cần)." />
            @if (isset($banner) && $banner->image)
                <img src="{{ \App\Helpers\Media::url($banner->image) }}" alt="Ảnh banner hiện tại" class="img-fluid rounded mb-2" style="max-height: 12rem">
            @endif
            <x-ui.file name="image" :label="isset($banner) ? 'Thay ảnh' : 'Ảnh banner'" hint="JPG, PNG hoặc WebP, tối đa 2MB. Nên dùng ảnh ngang tỉ lệ 3:1." />
        </x-ui.card>
    </div>
    <div class="col-lg-4">
        <x-ui.card title="Hiển thị">
            <x-ui.input name="sort_order" type="number" label="Thứ tự" :value="$banner->sort_order ?? 0" min="0" />
            <x-ui.input name="starts_at" type="datetime-local" label="Bắt đầu" :value="$dt($banner->starts_at ?? null)" hint="Để trống: hiển thị ngay." />
            <x-ui.input name="ends_at" type="datetime-local" label="Kết thúc" :value="$dt($banner->ends_at ?? null)" hint="Để trống: không giới hạn." />
            <input type="hidden" name="is_active" value="0">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $banner->is_active ?? true))>
                <label class="form-check-label" for="is_active">Đang bật</label>
            </div>
        </x-ui.card>
    </div>
</div>

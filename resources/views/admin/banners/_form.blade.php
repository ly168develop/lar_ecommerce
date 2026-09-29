@php($dt = fn ($value) => $value?->format('Y-m-d\TH:i'))
<div class="row g-3">
    <div class="col-lg-8">
        <x-ui.card title="Nội dung">
            <x-ui.select name="layout" label="Bố cục" hint="Với bố cục chia đôi, ảnh nên là ảnh sản phẩm/người mẫu tách nền hoặc tỉ lệ đứng; có thể để trống ảnh.">
                @foreach (\App\Models\Banner::LAYOUTS as $value => $label)
                    <option value="{{ $value }}" @selected(old('layout', $banner->layout ?? 'full') === $value)>{{ $label }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.input name="eyebrow" label="Dòng nhỏ phía trên (1)" :value="$banner->eyebrow ?? null" hint="VD: BỘ SƯU TẬP MỚI 2026." />
            <x-ui.input name="title" label="Tiêu đề (2)" :value="$banner->title ?? null" hint="Văn bản thay thế của ảnh; hiện thành tiêu đề lớn trên banner nếu bật tuỳ chọn bên dưới." required />
            <x-ui.input name="subtitle" label="Mô tả ngắn (3)" :value="$banner->subtitle ?? null" />
            <x-ui.input name="button_text" label="Chữ trên nút (4)" :value="$banner->button_text ?? null" hint="Mặc định: Mua ngay. Nút chỉ hiện khi có liên kết." />
            <x-ui.input name="accent_text" label="Câu chữ viết tay (6)" :value="$banner->accent_text ?? null" hint="VD: Be yourself, be stylish! (hiện ở bố cục chia đôi, hoặc ở bố cục toàn khung khi bật hiển thị chữ đè lên ảnh; nằm phía đối diện với chữ chính)." />
            <x-ui.select name="text_position" label="Vị trí chữ khi dùng ảnh toàn khung">
                @foreach (\App\Models\Banner::TEXT_POSITIONS as $value => $label)
                    <option value="{{ $value }}" @selected(old('text_position', $banner->text_position ?? 'left') === $value)>{{ $label }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.input name="link" label="Liên kết" :value="$banner->link ?? null" hint="VD: /categories/thoi-trang hoặc https://… (để trống nếu không cần)." />
            <input type="hidden" name="show_caption" value="0">
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="show_caption" value="1" id="show_caption" @checked(old('show_caption', $banner->show_caption ?? false))>
                <label class="form-check-label" for="show_caption">Hiển thị tiêu đề và nút "Mua ngay" (nếu có liên kết) đè lên ảnh (bố cục toàn khung)</label>
                <div class="form-text">Bật khi ảnh chưa có chữ. Nếu ảnh đã có sẵn chữ thì để tắt.</div>
            </div>
            @if (isset($banner) && $banner->image)
                <img src="{{ \App\Helpers\Media::url($banner->image) }}" alt="Ảnh banner hiện tại" class="img-fluid rounded mb-2" style="max-height: 12rem">
            @endif
            <x-ui.file name="image" :label="isset($banner) ? 'Thay ảnh (5)' : 'Ảnh banner (5)'" hint="JPG, PNG hoặc WebP, tối đa 2MB. Nên dùng ảnh ngang tỉ lệ 3:1." />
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

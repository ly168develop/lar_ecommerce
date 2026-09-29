@php($dt = fn ($value) => $value?->format('Y-m-d\TH:i'))

<div class="row g-3">
    <div class="col-lg-8">
        <x-ui.card title="Thông tin mã">
            <div class="row">
                <div class="col-md-6"><x-ui.input name="code" label="Mã" :value="$coupon->code ?? null" hint="Chữ in hoa, số, - và _. VD: SALE10" style="text-transform: uppercase" required /></div>
                <div class="col-md-3">
                    <x-ui.select name="type" label="Loại" required>
                        @foreach (\App\Enums\CouponType::cases() as $type)
                            <option value="{{ $type->value }}" @selected(old('type', ($coupon->type ?? \App\Enums\CouponType::Percent)->value) === $type->value)>{{ $type === \App\Enums\CouponType::Percent ? 'Phần trăm (%)' : 'Số tiền cố định (₫)' }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
                <div class="col-md-3"><x-ui.input name="value" type="number" label="Giá trị" :value="$coupon->value ?? null" min="1" required /></div>
            </div>
            <div class="row">
                <div class="col-md-6"><x-ui.input name="min_order_total" type="number" label="Đơn tối thiểu (₫)" :value="$coupon->min_order_total ?? 0" min="0" /></div>
                <div class="col-md-6"><x-ui.input name="max_discount" type="number" label="Giảm tối đa (₫)" :value="$coupon->max_discount ?? null" min="1" hint="Chỉ áp dụng cho loại phần trăm. Để trống: không giới hạn." /></div>
            </div>
        </x-ui.card>
    </div>
    <div class="col-lg-4">
        <x-ui.card title="Giới hạn & hiệu lực">
            <x-ui.input name="usage_limit" type="number" label="Tổng lượt dùng" :value="$coupon->usage_limit ?? null" min="1" hint="Để trống: không giới hạn." />
            <x-ui.input name="per_user_limit" type="number" label="Lượt dùng mỗi khách" :value="$coupon->per_user_limit ?? null" min="1" />
            <x-ui.input name="starts_at" type="datetime-local" label="Bắt đầu" :value="$dt($coupon->starts_at ?? null)" />
            <x-ui.input name="ends_at" type="datetime-local" label="Kết thúc" :value="$dt($coupon->ends_at ?? null)" />
            <input type="hidden" name="is_active" value="0">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $coupon->is_active ?? true))>
                <label class="form-check-label" for="is_active">Đang hoạt động</label>
            </div>
        </x-ui.card>
    </div>
</div>

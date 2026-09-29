@php($a = $address ?? null)
<div class="row">
    <div class="col-md-6"><x-ui.input name="recipient_name" label="Người nhận" :value="$a?->recipient_name" autocomplete="name" required /></div>
    <div class="col-md-6"><x-ui.input name="phone" type="tel" label="Số điện thoại" :value="$a?->phone" autocomplete="tel" inputmode="tel" required /></div>
</div>
<x-ui.input name="line1" label="Địa chỉ" :value="$a?->line1" hint="Số nhà, tên đường" autocomplete="address-line1" required />
<x-ui.input name="line2" label="Địa chỉ bổ sung" :value="$a?->line2" autocomplete="address-line2" />
<div class="row">
    <div class="col-md-4"><x-ui.input name="ward" label="Phường/Xã" :value="$a?->ward" /></div>
    <div class="col-md-4"><x-ui.input name="district" label="Quận/Huyện" :value="$a?->district" /></div>
    <div class="col-md-4"><x-ui.input name="city" label="Tỉnh/Thành phố" :value="$a?->city" autocomplete="address-level1" required /></div>
</div>
<x-ui.input name="label" label="Tên gợi nhớ" :value="$a?->label" hint="VD: Nhà riêng, Văn phòng." maxlength="50" />
<input type="hidden" name="is_default" value="0">
<div class="form-check mb-3">
    <input class="form-check-input" type="checkbox" name="is_default" value="1" id="is_default" @checked(old('is_default', $a?->is_default))>
    <label class="form-check-label" for="is_default">Đặt làm địa chỉ mặc định</label>
</div>

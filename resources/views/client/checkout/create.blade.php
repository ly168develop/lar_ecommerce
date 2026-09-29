@extends('layouts.client')

@section('title', 'Thanh toán')
@section('robots', 'noindex,nofollow')

@php
    $user = auth()->user();
    $default = $addresses->first();
    $useSaved = $addresses->isNotEmpty() && old('address_id', $default?->id) !== '' && ! old('address.line1');
    $chosen = (int) old('address_id', $default?->id);
@endphp

@section('content')
    <h1 class="h3 mb-3">Thanh toán</h1>

    @if ($errors->has('notice'))
        <x-ui.alert type="danger">{{ $errors->first('notice') }}</x-ui.alert>
    @endif

    <form method="POST" action="{{ route('checkout.store') }}" novalidate>
        @csrf
        <input type="hidden" name="expected_total" value="{{ $summary->total }}">

        <div class="row g-4">
            <div class="col-lg-7">
                <x-ui.card title="Thông tin liên hệ" class="mb-3">
                    <x-ui.input name="customer_name" label="Họ và tên" :value="$user->name" autocomplete="name" required />
                    <div class="row">
                        <div class="col-md-6"><x-ui.input name="customer_email" type="email" label="Email" :value="$user->email" autocomplete="email" required /></div>
                        <div class="col-md-6"><x-ui.input name="customer_phone" type="tel" label="Số điện thoại" :value="$user->phone" autocomplete="tel" inputmode="tel" required /></div>
                    </div>
                </x-ui.card>

                <x-ui.card title="Địa chỉ giao hàng" class="mb-3">
                    <p class="small mb-2"><a href="{{ route('addresses.index') }}">Quản lý sổ địa chỉ</a></p>
                    @if ($addresses->isNotEmpty())
                        <fieldset class="mb-3">
                            <legend class="visually-hidden">Chọn địa chỉ</legend>
                            @foreach ($addresses as $address)
                                <div class="form-check border rounded-3 p-3 ps-5 mb-2">
                                    <input class="form-check-input" type="radio" name="address_id" id="addr-{{ $address->id }}" value="{{ $address->id }}" @checked($useSaved && $chosen === $address->id)>
                                    <label class="form-check-label d-block" for="addr-{{ $address->id }}">
                                        <span class="fw-medium">{{ $address->recipient_name }}</span> · {{ $address->phone }}<br>
                                        <span class="text-body-secondary small">{{ collect([$address->line1, $address->line2, $address->ward, $address->district, $address->city, $address->province])->filter()->implode(', ') }}</span>
                                    </label>
                                </div>
                            @endforeach
                            <div class="form-check border rounded-3 p-3 ps-5">
                                <input class="form-check-input" type="radio" name="address_id" id="addr-new" value="" @checked(! $useSaved)>
                                <label class="form-check-label" for="addr-new">Dùng địa chỉ mới</label>
                            </div>
                        </fieldset>
                        @error('address_id')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                    @endif

                    <div id="new-address" @if ($useSaved) hidden @endif>
                        <x-ui.input name="address[recipient_name]" label="Người nhận" autocomplete="shipping name" />
                        <x-ui.input name="address[phone]" type="tel" label="Số điện thoại người nhận" autocomplete="shipping tel" inputmode="tel" />
                        <x-ui.input name="address[line1]" label="Địa chỉ" hint="Số nhà, tên đường" autocomplete="shipping address-line1" />
                        <x-ui.input name="address[line2]" label="Địa chỉ bổ sung" autocomplete="shipping address-line2" />
                        <div class="row">
                            <div class="col-md-4"><x-ui.input name="address[ward]" label="Phường/Xã" /></div>
                            <div class="col-md-4"><x-ui.input name="address[district]" label="Quận/Huyện" /></div>
                            <div class="col-md-4"><x-ui.input name="address[city]" label="Tỉnh/Thành phố" autocomplete="shipping address-level1" /></div>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="save_address" value="1" id="save_address" @checked(old('save_address'))>
                            <label class="form-check-label" for="save_address">Lưu địa chỉ này cho lần sau</label>
                        </div>
                    </div>
                </x-ui.card>

                <x-ui.card title="Phương thức thanh toán" class="mb-3">
                    @foreach ($methods as $method)
                        <x-ui.radio name="payment_method" :value="$method->value" :label="$method->label()" :checked="$loop->first" />
                    @endforeach
                    @error('payment_method')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </x-ui.card>

                <x-ui.card title="Ghi chú">
                    <x-ui.textarea name="note" label="Ghi chú cho đơn hàng" rows="3" hint="Tối đa 500 ký tự." />
                </x-ui.card>
            </div>

            <div class="col-lg-5">
                <x-ui.card title="Đơn hàng của bạn">
                    <ul class="list-unstyled mb-3">
                        @foreach ($summary->lines as $line)
                            <li class="d-flex justify-content-between gap-2 py-1">
                                <span>{{ $line->name() }}@if ($line->label()) <span class="text-body-secondary">({{ $line->label() }})</span>@endif × {{ $line->quantity }}</span>
                                <span class="text-nowrap">{{ \App\Helpers\Money::format($line->lineTotal()) }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <dl class="mb-3">
                        <div class="d-flex justify-content-between"><dt class="fw-normal">Tạm tính</dt><dd>{{ \App\Helpers\Money::format($summary->subtotal) }}</dd></div>
                        @if ($summary->discount > 0)
                            <div class="d-flex justify-content-between text-success"><dt class="fw-normal">Giảm giá ({{ $summary->coupon->code }})</dt><dd>−{{ \App\Helpers\Money::format($summary->discount) }}</dd></div>
                        @endif
                        <div class="d-flex justify-content-between"><dt class="fw-normal">Phí vận chuyển</dt><dd>{{ $summary->shipping > 0 ? \App\Helpers\Money::format($summary->shipping) : 'Miễn phí' }}</dd></div>
                        <hr>
                        <div class="d-flex justify-content-between fs-5 fw-semibold"><dt>Tổng cộng</dt><dd class="mb-0">{{ \App\Helpers\Money::format($summary->total) }}</dd></div>
                        <div class="small text-body-secondary text-end">Đã gồm VAT {{ \App\Helpers\Money::format($summary->tax) }}</div>
                    </dl>
                    <div class="d-grid"><x-ui.button class="btn-lg">Đặt hàng</x-ui.button></div>
                    <p class="small text-body-secondary mt-2 mb-0">Bằng việc đặt hàng, bạn đồng ý thanh toán khi nhận hàng theo tổng tiền trên.</p>
                    <a href="{{ route('cart.show') }}" class="small">← Quay lại giỏ hàng</a>
                </x-ui.card>
            </div>
        </div>
    </form>

    <script>
        // Show the new-address fields only when "Dùng địa chỉ mới" is chosen.
        (() => {
            const panel = document.getElementById('new-address');
            const radios = document.querySelectorAll('input[name="address_id"]');
            if (!radios.length) return;
            const sync = () => { panel.hidden = !document.getElementById('addr-new').checked; };
            radios.forEach((r) => r.addEventListener('change', sync));
        })();
    </script>
@endsection

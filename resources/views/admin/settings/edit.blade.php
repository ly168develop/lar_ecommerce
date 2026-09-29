@extends('layouts.admin')

@section('title', 'Cài đặt')
@section('heading', 'Cài đặt cửa hàng')

@section('breadcrumb')
    <x-ui.breadcrumb :items="['Tổng quan' => route('admin.dashboard'), 'Cài đặt' => null]" />
@endsection

@section('content')
    @cannot('settings.update')
        <x-ui.alert type="info">Bạn chỉ có quyền xem cài đặt.</x-ui.alert>
    @endcannot

    <form method="POST" action="{{ route('admin.settings.update') }}" novalidate>
        @csrf
        @method('PUT')
        <fieldset @disabled(auth()->user()->cannot('settings.update')) class="border-0 p-0 m-0">
            <div class="row g-3">
                <div class="col-lg-6">
                    <x-ui.card title="Thông tin cửa hàng">
                        <x-ui.input name="store_name" label="Tên cửa hàng" :value="$values['store_name']" hint="Hiển thị ở đầu trang, tiêu đề trình duyệt và chân trang." required />
                        <x-ui.input name="store_tagline" label="Khẩu hiệu" :value="$values['store_tagline']" />
                        <div class="row">
                            <div class="col-md-6"><x-ui.input name="store_phone" type="tel" label="Điện thoại" :value="$values['store_phone']" /></div>
                            <div class="col-md-6"><x-ui.input name="store_email" type="email" label="Email liên hệ" :value="$values['store_email']" /></div>
                        </div>
                        <x-ui.input name="store_address" label="Địa chỉ" :value="$values['store_address']" />
                    </x-ui.card>
                </div>
                <div class="col-lg-6">
                    <x-ui.card title="Vận chuyển (VND)" class="mb-3">
                        <x-ui.input name="shipping_flat_rate" type="number" label="Phí vận chuyển cố định" :value="$values['shipping_flat_rate']" min="0" required />
                        <x-ui.input name="shipping_free_threshold" type="number" label="Miễn phí vận chuyển từ" :value="$values['shipping_free_threshold']" min="0" hint="Áp dụng khi tạm tính sau giảm giá đạt mức này. Đơn đã đặt không bị ảnh hưởng." required />
                    </x-ui.card>
                    <x-ui.card title="SEO">
                        <x-ui.textarea name="seo_description" label="Mô tả trang chủ" :value="$values['seo_description']" rows="3" hint="Tối đa 320 ký tự." />
                    </x-ui.card>
                </div>
            </div>
            @can('settings.update')
                <div class="mt-3"><x-ui.button>Lưu cài đặt</x-ui.button></div>
            @endcan
        </fieldset>
    </form>
@endsection

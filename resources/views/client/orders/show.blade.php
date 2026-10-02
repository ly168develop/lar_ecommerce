@extends('layouts.account')

@section('title', 'Đơn hàng '.$order->code)
@section('robots', 'noindex,nofollow')

@section('account-content')
    @php($address = $order->shipping_address)
    <nav aria-label="Đường dẫn">
        <ol class="breadcrumb mb-3">
            <li class="breadcrumb-item"><a href="{{ route('orders.index') }}">Đơn hàng của tôi</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $order->code }}</li>
        </ol>
    </nav>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0">Đơn hàng {{ $order->code }}</h1>
        <div class="d-flex gap-2">
            <x-ui.badge :color="$order->status->color()" class="fs-6">{{ $order->status->label() }}</x-ui.badge>
            <x-ui.badge :color="$order->payment_status->color()" class="fs-6">{{ $order->payment_status->label() }}</x-ui.badge>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <x-ui.card title="Sản phẩm" flush class="mb-3">
                <x-ui.table caption="Sản phẩm trong đơn">
                    <x-slot:head>
                        <th scope="col">Sản phẩm</th><th scope="col" class="text-end">Đơn giá</th><th scope="col" class="text-end">SL</th><th scope="col" class="text-end">Thành tiền</th>
                    </x-slot:head>
                    @foreach ($order->items as $item)
                        <tr>
                            <td>
                                <div class="fw-medium">{{ $item->product_name }}</div>
                                <div class="small text-body-secondary">{{ $item->sku }}@if ($item->options) · {{ \App\Support\VariantOptions::format($item->options) }}@endif</div>
                            </td>
                            <td class="text-end text-nowrap">{{ \App\Helpers\Money::format($item->unit_price) }}</td>
                            <td class="text-end">{{ $item->quantity }}</td>
                            <td class="text-end text-nowrap">{{ \App\Helpers\Money::format($item->line_total) }}</td>
                        </tr>
                    @endforeach
                </x-ui.table>
            </x-ui.card>

            <x-ui.card title="Tiến trình đơn hàng">
                <ol class="list-unstyled mb-0">
                    @foreach ($order->statusHistories->sortByDesc('id') as $history)
                        <li class="d-flex gap-3 py-1">
                            <span class="text-body-secondary small text-nowrap">{{ $history->created_at->format('d/m/Y H:i') }}</span>
                            <span><strong>{{ $history->to_status->label() }}</strong>@if ($history->note) — {{ $history->note }}@endif</span>
                        </li>
                    @endforeach
                </ol>
            </x-ui.card>
        </div>

        <div class="col-lg-4">
            <x-ui.card title="Thanh toán" class="mb-3">
                <dl class="mb-0">
                    <div class="d-flex justify-content-between"><dt class="fw-normal">Tạm tính</dt><dd>{{ \App\Helpers\Money::format($order->subtotal) }}</dd></div>
                    @if ($order->discount_total > 0)
                        <div class="d-flex justify-content-between text-success"><dt class="fw-normal">Giảm giá @if ($order->coupon_code)({{ $order->coupon_code }})@endif</dt><dd>−{{ \App\Helpers\Money::format($order->discount_total) }}</dd></div>
                    @endif
                    <div class="d-flex justify-content-between"><dt class="fw-normal">Phí vận chuyển</dt><dd>{{ $order->shipping_total > 0 ? \App\Helpers\Money::format($order->shipping_total) : 'Miễn phí' }}</dd></div>
                    <hr>
                    <div class="d-flex justify-content-between fs-5 fw-semibold"><dt>Tổng cộng</dt><dd class="mb-0">{{ \App\Helpers\Money::format($order->grand_total) }}</dd></div>
                    <div class="small text-body-secondary text-end">Đã gồm VAT {{ \App\Helpers\Money::format($order->tax_total) }}</div>
                </dl>
                @if ($payment)
                    <p class="small text-body-secondary mt-3 mb-0">Phương thức: {{ $payment->method->label() }}</p>
                @endif
            </x-ui.card>

            @if ($order->needsRefund())
                <x-ui.alert type="info">Đơn đã huỷ và khoản thanh toán của bạn sẽ được hoàn lại. Cửa hàng sẽ liên hệ khi hoàn tất.</x-ui.alert>
            @endif

            @if ($transferInstructions)
                <x-ui.card title="Hướng dẫn chuyển khoản" class="mb-3">
                    <dl class="mb-2">
                        @foreach ($transferInstructions as $label => $value)
                            <div class="d-flex justify-content-between gap-2"><dt class="fw-normal text-body-secondary">{{ $label }}</dt><dd class="mb-1 text-end fw-medium">{{ $value }}</dd></div>
                        @endforeach
                    </dl>
                    <p class="small text-body-secondary mb-0">Vui lòng ghi đúng nội dung chuyển khoản. Đơn hàng sẽ được xử lý sau khi chúng tôi nhận được tiền.</p>
                </x-ui.card>
            @endif

            @if ($canPayOnline)
                <x-ui.card title="Thanh toán trực tuyến" class="mb-3">
                    <p class="small text-body-secondary">Đơn hàng chưa được thanh toán qua {{ $payment->method->label() }}.</p>
                    <form method="POST" action="{{ route('orders.pay', $order) }}" class="d-grid">
                        @csrf
                        <x-ui.button>{{ $payment->status === \App\Enums\PaymentStatus::Failed ? 'Thử thanh toán lại' : 'Thanh toán ngay' }}</x-ui.button>
                    </form>
                </x-ui.card>
            @endif

            @if ($canCancel)
                <x-ui.card title="Huỷ đơn hàng" class="mb-3">
                    <p class="small text-body-secondary">Bạn có thể huỷ đơn khi cửa hàng chưa xác nhận. Sản phẩm sẽ được trả lại kho.</p>
                    <button type="button" class="btn btn-outline-danger w-100" data-confirm
                            data-action="{{ route('orders.cancel', $order) }}" data-method="POST"
                            data-message="Huỷ đơn hàng {{ $order->code }}?" data-confirm-label="Huỷ đơn">Huỷ đơn hàng</button>
                </x-ui.card>
            @endif

            <x-ui.card title="Giao hàng đến">
                <div class="fw-medium">{{ $address['recipient_name'] ?? $order->customer_name }}</div>
                <div>{{ $address['phone'] ?? $order->customer_phone }}</div>
                <div class="text-body-secondary">{{ collect([$address['line1'] ?? null, $address['line2'] ?? null, $address['ward'] ?? null, $address['district'] ?? null, $address['city'] ?? null, $address['province'] ?? null])->filter()->implode(', ') }}</div>
                @if ($order->note)<hr><div class="small"><span class="text-body-secondary">Ghi chú:</span> {{ $order->note }}</div>@endif
            </x-ui.card>
        </div>
    </div>
@endsection

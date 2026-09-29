@extends('layouts.admin')

@section('title', 'Đơn '.$order->code)
@section('heading', 'Đơn '.$order->code)

@section('breadcrumb')
    <x-ui.breadcrumb :items="['Tổng quan' => route('admin.dashboard'), 'Đơn hàng' => route('admin.orders.index'), $order->code => null]" />
@endsection

@section('content')
    @php($address = $order->shipping_address)
    @php($money = fn (int $v) => \App\Helpers\Money::format($v))

    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
        <x-ui.badge :color="$order->status->color()" class="fs-6">{{ $order->status->label() }}</x-ui.badge>
        <x-ui.badge :color="$order->payment_status->color()" class="fs-6">{{ $order->payment_status->label() }}</x-ui.badge>
        @if ($order->needsRefund())<x-ui.badge color="danger" class="fs-6">Đã thu tiền, cần hoàn cho khách</x-ui.badge>@endif
        <span class="text-body-secondary small ms-auto">Đặt lúc {{ $order->placed_at?->format('d/m/Y H:i') }}</span>
    </div>

    <div class="row g-3">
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
                            <td class="text-end text-nowrap">{{ $money($item->unit_price) }}</td>
                            <td class="text-end">{{ $item->quantity }}</td>
                            <td class="text-end text-nowrap">{{ $money($item->line_total) }}</td>
                        </tr>
                    @endforeach
                </x-ui.table>
                <div class="p-3 border-top">
                    <dl class="mb-0 ms-auto" style="max-width: 20rem">
                        <div class="d-flex justify-content-between"><dt class="fw-normal">Tạm tính</dt><dd class="mb-1">{{ $money($order->subtotal) }}</dd></div>
                        @if ($order->discount_total > 0)<div class="d-flex justify-content-between text-success"><dt class="fw-normal">Giảm giá {{ $order->coupon_code ? '('.$order->coupon_code.')' : '' }}</dt><dd class="mb-1">−{{ $money($order->discount_total) }}</dd></div>@endif
                        <div class="d-flex justify-content-between"><dt class="fw-normal">Vận chuyển</dt><dd class="mb-1">{{ $money($order->shipping_total) }}</dd></div>
                        <div class="d-flex justify-content-between fw-semibold fs-5"><dt>Tổng cộng</dt><dd class="mb-0">{{ $money($order->grand_total) }}</dd></div>
                        <div class="small text-body-secondary text-end">Đã gồm VAT {{ $money($order->tax_total) }}</div>
                    </dl>
                </div>
            </x-ui.card>

            <x-ui.card title="Tiến trình">
                <ol class="list-unstyled mb-0">
                    @foreach ($order->statusHistories->sortByDesc('id') as $history)
                        <li class="d-flex gap-3 py-1">
                            <span class="text-body-secondary small text-nowrap">{{ $history->created_at->format('d/m/Y H:i') }}</span>
                            <span>
                                <strong>{{ $history->to_status->label() }}</strong>
                                <span class="text-body-secondary small">bởi {{ $history->changedBy?->name ?? ($history->changed_by ? 'người dùng đã xoá' : 'hệ thống') }}</span>
                                @if ($history->note)<div class="small">{{ $history->note }}</div>@endif
                            </span>
                        </li>
                    @endforeach
                </ol>
            </x-ui.card>
        </div>

        <div class="col-lg-4">
            @can('orders.update')
                <x-ui.card title="Xử lý đơn hàng" class="mb-3">
                    @if ($transitions === [])
                        <p class="small text-body-secondary mb-0">Đơn đã ở trạng thái cuối, không thể thay đổi.</p>
                    @else
                        <form method="POST" action="{{ route('admin.orders.status', $order) }}" novalidate>
                            @csrf
                            <x-ui.select name="status" label="Chuyển sang" required>
                                @foreach ($transitions as $next)
                                    @continue($next === \App\Enums\OrderStatus::Cancelled && ! auth()->user()->can('orders.cancel'))
                                    @continue($next === \App\Enums\OrderStatus::Refunded && ! auth()->user()->can('orders.refund'))
                                    <option value="{{ $next->value }}">{{ $next->label() }}</option>
                                @endforeach
                            </x-ui.select>
                            <x-ui.input name="note" label="Ghi chú" hint="Hiển thị cho khách trong tiến trình đơn." />
                            <x-ui.button class="w-100">Cập nhật trạng thái</x-ui.button>
                        </form>
                    @endif
                </x-ui.card>
            @endcan

            <x-ui.card title="Thanh toán" class="mb-3">
                @if ($payment)
                    <dl class="mb-3">
                        <div class="d-flex justify-content-between"><dt class="fw-normal">Phương thức</dt><dd class="mb-1">{{ $payment->method->label() }}</dd></div>
                        <div class="d-flex justify-content-between"><dt class="fw-normal">Trạng thái</dt><dd class="mb-1"><x-ui.badge :color="$payment->status->color()">{{ $payment->status->label() }}</x-ui.badge></dd></div>
                        <div class="d-flex justify-content-between"><dt class="fw-normal">Số tiền</dt><dd class="mb-1">{{ $money($payment->amount) }}</dd></div>
                        @if ($payment->paid_at)<div class="d-flex justify-content-between"><dt class="fw-normal">Thanh toán lúc</dt><dd class="mb-1">{{ $payment->paid_at->format('d/m/Y H:i') }}</dd></div>@endif
                    </dl>

                    @can('orders.update')
                        @if ($payment->status !== \App\Enums\PaymentStatus::Paid && $payment->status !== \App\Enums\PaymentStatus::Refunded && ! in_array($order->status, [\App\Enums\OrderStatus::Cancelled, \App\Enums\OrderStatus::Refunded], true))
                            <form method="POST" action="{{ route('admin.orders.paid', $order) }}" class="mb-2" novalidate>
                                @csrf
                                <x-ui.input name="note" id="paid-note" label="Ghi chú xác nhận" hint="VD: đã nhận chuyển khoản VCB 14:05." />
                                <x-ui.button variant="outline-success" class="w-100">Xác nhận đã nhận tiền</x-ui.button>
                            </form>
                        @endif
                    @endcan
                    @can('orders.refund')
                        @if ($payment->status === \App\Enums\PaymentStatus::Paid && $order->status === \App\Enums\OrderStatus::Cancelled)
                            <form method="POST" action="{{ route('admin.orders.refund', $order) }}" novalidate>
                                @csrf
                                <x-ui.input name="note" id="refund-note" label="Ghi chú hoàn tiền" />
                                <x-ui.button variant="outline-danger" class="w-100">Ghi nhận đã hoàn tiền</x-ui.button>
                            </form>
                            <p class="small text-body-secondary mt-2 mb-0">Hoàn tiền cho khách bằng cổng thanh toán/chuyển khoản/tiền mặt trước, rồi ghi nhận tại đây.</p>
                        @endif
                    @endcan
                @else
                    <p class="text-body-secondary small mb-0">Chưa có thông tin thanh toán.</p>
                @endif
            </x-ui.card>

            <x-ui.card title="Khách hàng" class="mb-3">
                <div class="fw-medium">{{ $order->customer_name }}</div>
                <div>{{ $order->customer_email }}</div>
                <div>{{ $order->customer_phone }}</div>
                @if ($order->user)<div class="small mt-1">Tài khoản: @can('users.view')<a href="{{ route('admin.users.edit', $order->user) }}">{{ $order->user->email }}</a>@else{{ $order->user->email }}@endcan</div>@endif
            </x-ui.card>

            <x-ui.card title="Giao hàng đến">
                <div class="fw-medium">{{ $address['recipient_name'] ?? $order->customer_name }}</div>
                <div>{{ $address['phone'] ?? $order->customer_phone }}</div>
                <div class="text-body-secondary">{{ collect([$address['line1'] ?? null, $address['line2'] ?? null, $address['ward'] ?? null, $address['district'] ?? null, $address['city'] ?? null, $address['province'] ?? null])->filter()->implode(', ') }}</div>
                @if ($order->note)<hr><div class="small"><span class="text-body-secondary">Ghi chú của khách:</span> {{ $order->note }}</div>@endif
            </x-ui.card>
        </div>
    </div>
@endsection

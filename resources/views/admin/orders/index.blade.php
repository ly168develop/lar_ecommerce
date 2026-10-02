@extends('layouts.admin')

@section('title', 'Đơn hàng')
@section('heading', 'Đơn hàng')

@section('breadcrumb')
    <x-ui.breadcrumb :items="['Tổng quan' => route('admin.dashboard'), 'Đơn hàng' => null]" />
@endsection

@section('content')
    <x-ui.tabs :items="[
        ['label' => 'Tất cả', 'href' => route('admin.orders.index'), 'active' => ! $filters['needs_refund'] && blank($filters['status'] ?? null)],
        ['label' => 'Chờ xác nhận', 'href' => route('admin.orders.index', ['status' => 'pending']), 'active' => ($filters['status'] ?? null) === 'pending'],
        ['label' => 'Cần hoàn tiền', 'href' => route('admin.orders.index', ['needs_refund' => 1]), 'active' => $filters['needs_refund']],
    ]" />

    <x-ui.card flush>
        <x-slot:footer>{{ $orders->links() }}</x-slot:footer>

        <form method="GET" class="row g-2 m-0 p-3 border-bottom" role="search" data-no-loading>
            @if ($filters['needs_refund'])<input type="hidden" name="needs_refund" value="1">@endif
            <div class="col-md-3">
                <label for="q" class="visually-hidden">Tìm kiếm</label>
                <input id="q" name="q" type="search" class="form-control" placeholder="Mã đơn, tên, email, SĐT…" value="{{ $filters['q'] ?? '' }}">
            </div>
            <div class="col-6 col-md-2">
                <label for="status" class="visually-hidden">Trạng thái</label>
                <select id="status" name="status" class="form-select">
                    <option value="">Mọi trạng thái</option>
                    @foreach (\App\Enums\OrderStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="payment_status" class="visually-hidden">Thanh toán</label>
                <select id="payment_status" name="payment_status" class="form-select">
                    <option value="">Mọi thanh toán</option>
                    @foreach (\App\Enums\PaymentStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(($filters['payment_status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2"><label for="from" class="visually-hidden">Từ ngày</label><input id="from" name="from" type="date" class="form-control" value="{{ $filters['from'] ?? '' }}" title="Từ ngày"></div>
            <div class="col-6 col-md-2"><label for="to" class="visually-hidden">Đến ngày</label><input id="to" name="to" type="date" class="form-control" value="{{ $filters['to'] ?? '' }}" title="Đến ngày"></div>
            <div class="col-md-1 d-grid"><button class="btn btn-outline-secondary" type="submit">Lọc</button></div>
        </form>

        @if ($orders->isEmpty())
            <x-ui.empty-state icon="bag" title="Không có đơn hàng phù hợp" text="Thử đổi bộ lọc.">
                <x-ui.button variant="outline-secondary" :href="route('admin.orders.index')" class="btn-sm">Xoá bộ lọc</x-ui.button>
            </x-ui.empty-state>
        @else
            <x-ui.table caption="Danh sách đơn hàng">
                <x-slot:head>
                    <th scope="col">Đơn hàng</th><th scope="col" class="d-none d-md-table-cell">Khách hàng</th><th scope="col">Trạng thái</th>
                    <th scope="col" class="d-none d-lg-table-cell">Thanh toán</th><th scope="col" class="text-end">Tổng tiền</th><th scope="col"><span class="visually-hidden">Xem</span></th>
                </x-slot:head>
                @foreach ($orders as $order)
                    <tr>
                        <td>
                            <div class="fw-medium">{{ $order->code }}</div>
                            <div class="small text-body-secondary">{{ $order->placed_at?->format('d/m/Y H:i') }} · {{ $order->items_count }} sản phẩm</div>
                        </td>
                        <td class="d-none d-md-table-cell">{{ $order->customer_name }}<div class="small text-body-secondary">{{ $order->customer_phone }}</div></td>
                        <td><x-ui.badge :color="$order->status->color()">{{ $order->status->label() }}</x-ui.badge></td>
                        <td class="d-none d-lg-table-cell">
                            <x-ui.badge :color="$order->payment_status->color()">{{ $order->payment_status->label() }}</x-ui.badge>
                            @if ($order->needsRefund())<x-ui.badge color="danger">Cần hoàn tiền</x-ui.badge>@endif
                            <div class="small text-body-secondary">{{ $order->payments->last()?->method->label() }}</div>
                        </td>
                        <td class="text-end text-nowrap">{{ \App\Helpers\Money::format($order->grand_total) }}</td>
                        <td class="text-end"><a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-outline-secondary">Xem</a></td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
@endsection

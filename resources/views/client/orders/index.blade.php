@extends('layouts.account')

@section('title', 'Đơn hàng của tôi')
@section('robots', 'noindex,nofollow')

@section('account-content')
    <h1 class="h3 mb-3">Đơn hàng của tôi</h1>

    @if ($orders->isEmpty())
        <x-ui.empty-state icon="bag" title="Bạn chưa có đơn hàng nào" text="Đơn hàng sau khi đặt sẽ hiển thị tại đây.">
            <x-ui.button :href="route('products.index')">Bắt đầu mua sắm</x-ui.button>
        </x-ui.empty-state>
    @else
        <x-ui.card flush>
            <x-slot:footer>{{ $orders->links() }}</x-slot:footer>
            <x-ui.table caption="Danh sách đơn hàng">
                <x-slot:head>
                    <th scope="col">Mã đơn</th><th scope="col">Ngày đặt</th><th scope="col" class="d-none d-md-table-cell text-end">Sản phẩm</th>
                    <th scope="col">Trạng thái</th><th scope="col" class="text-end">Tổng tiền</th><th scope="col"><span class="visually-hidden">Xem</span></th>
                </x-slot:head>
                @foreach ($orders as $order)
                    <tr>
                        <td class="fw-medium">{{ $order->code }}</td>
                        <td class="text-nowrap small">{{ $order->placed_at?->format('d/m/Y H:i') }}</td>
                        <td class="d-none d-md-table-cell text-end">{{ $order->items_count }}</td>
                        <td><x-ui.badge :color="$order->status->color()">{{ $order->status->label() }}</x-ui.badge></td>
                        <td class="text-end text-nowrap">{{ \App\Helpers\Money::format($order->grand_total) }}</td>
                        <td class="text-end"><a href="{{ route('orders.show', $order) }}" class="btn btn-sm btn-outline-secondary">Chi tiết</a></td>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>
    @endif
@endsection

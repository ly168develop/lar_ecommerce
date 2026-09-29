@extends('layouts.admin')

@section('title', 'Tổng quan')
@section('heading', 'Tổng quan')

@section('content')
    @php($money = fn (int $v) => \App\Helpers\Money::format($v))

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-4"><x-ui.stat label="Doanh thu" :value="$money($stats['revenue'])" icon="cash-coin" hint="Đơn đã thanh toán" /></div>
        <div class="col-6 col-xl-4"><x-ui.stat label="Đơn hàng" :value="number_format($stats['orders'])" icon="bag" :hint="$stats['pending_orders'].' đơn chờ xác nhận'" /></div>
        <div class="col-6 col-xl-4"><x-ui.stat label="Khách hàng" :value="number_format($stats['customers'])" icon="people" /></div>
        <div class="col-6 col-xl-4"><x-ui.stat label="Sản phẩm đang bán" :value="number_format($stats['products'])" icon="box-seam" /></div>
        <div class="col-6 col-xl-4">@can('inventory.view')<x-ui.stat label="Tồn kho thấp" :value="number_format($stats['low_stock'])" icon="exclamation-triangle" hint="Cần nhập thêm hàng" :href="route('admin.inventory.index', ['low' => 1])" />@else<x-ui.stat label="Tồn kho thấp" :value="number_format($stats['low_stock'])" icon="exclamation-triangle" />@endcan</div>
    </div>

    @can('reports.view')
        <div class="row g-3 mb-3">
            <div class="col-lg-8">
                <x-ui.card title="Doanh thu 30 ngày qua">
                    <x-slot:actions><a href="{{ route('admin.reports.show') }}" class="small">Báo cáo chi tiết</a></x-slot:actions>
                    <x-ui.chart id="dashRevenue" type="line" format="money" label="Doanh thu 30 ngày qua"
                                :labels="$series->pluck('label')" :datasets="[['label' => 'Doanh thu', 'data' => $series->pluck('revenue')]]" />
                </x-ui.card>
            </div>
            <div class="col-lg-4">
                <x-ui.card title="Đơn theo trạng thái">
                    <x-ui.chart id="dashStatus" type="doughnut" label="Đơn hàng theo trạng thái"
                                :labels="array_values(\App\Http\Controllers\Admin\ReportController::statusLabels())" :datasets="[['data' => array_values($statuses)]]" />
                </x-ui.card>
            </div>
            <div class="col-lg-6">
                <x-ui.card title="Sản phẩm bán chạy" flush>
                    @if ($topProducts->isEmpty())
                        <x-ui.empty-state icon="box-seam" title="Chưa có dữ liệu bán hàng" />
                    @else
                        <ul class="list-group list-group-flush">
                            @foreach ($topProducts as $row)
                                <li class="list-group-item d-flex justify-content-between gap-2"><span>{{ $row->name }}</span><span class="text-body-secondary text-nowrap">{{ number_format($row->units) }} đã bán</span></li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>
            </div>
            <div class="col-lg-6">
                <x-ui.card title="Doanh thu theo danh mục">
                    @if ($categories->isEmpty())
                        <x-ui.empty-state icon="diagram-3" title="Chưa có doanh thu" />
                    @else
                        <x-ui.chart id="dashCategories" type="bar" format="money" label="Doanh thu theo danh mục" :height="220"
                                    :labels="$categories->pluck('name')" :datasets="[['label' => 'Doanh thu', 'data' => $categories->pluck('revenue')]]" />
                    @endif
                </x-ui.card>
            </div>
        </div>
    @endcan

    <div class="row g-3">
        <div class="col-lg-7">
            <x-ui.card title="Đơn hàng gần đây" flush>
                @if ($recentOrders->isEmpty())
                    <x-ui.empty-state icon="bag" title="Chưa có đơn hàng" text="Đơn hàng mới sẽ xuất hiện tại đây." />
                @else
                    <x-ui.table caption="Đơn hàng gần đây">
                        <x-slot:head>
                            <th scope="col">Mã đơn</th><th scope="col">Khách hàng</th><th scope="col">Trạng thái</th><th scope="col" class="text-end">Tổng tiền</th>
                        </x-slot:head>
                        @foreach ($recentOrders as $order)
                            <tr>
                                <td>{{ $order->code }}</td>
                                <td>{{ $order->customer_name }}</td>
                                <td><x-ui.badge :color="$order->status->color()">{{ $order->status->label() }}</x-ui.badge></td>
                                <td class="text-end">{{ $money($order->grand_total) }}</td>
                            </tr>
                        @endforeach
                    </x-ui.table>
                @endif
            </x-ui.card>
        </div>
        <div class="col-lg-5">
            <x-ui.card title="Khách hàng mới" flush class="mb-3">
                @if ($recentCustomers->isEmpty())
                    <x-ui.empty-state icon="people" title="Chưa có khách hàng" />
                @else
                    <ul class="list-group list-group-flush">
                        @foreach ($recentCustomers as $customer)
                            <li class="list-group-item d-flex justify-content-between">
                                <span>{{ $customer->name }}</span>
                                <span class="text-body-secondary small">{{ $customer->created_at->diffForHumans() }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
            <x-ui.card title="Đánh giá mới" flush>
                @if ($recentReviews->isEmpty())
                    <x-ui.empty-state icon="star" title="Chưa có đánh giá" />
                @else
                    <ul class="list-group list-group-flush">
                        @foreach ($recentReviews as $review)
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between"><span>{{ $review->product?->name ?? 'Sản phẩm đã xoá' }}</span><span aria-label="{{ $review->rating }} sao">{{ $review->rating }}/5 ★</span></div>
                                <div class="small text-body-secondary">{{ $review->user?->name }}</div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        </div>
    </div>
@endsection

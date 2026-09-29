@php($s = $data['summary'])

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><x-ui.stat label="Doanh thu" :value="$money($s['revenue'])" icon="cash-coin" :hint="$s['paid_orders'].' đơn đã thanh toán'" /></div>
    <div class="col-6 col-xl-3"><x-ui.stat label="Đơn hàng (hợp lệ)" :value="number_format($s['orders'])" icon="bag" :hint="$s['items'].' sản phẩm đã bán'" /></div>
    <div class="col-6 col-xl-3"><x-ui.stat label="Giá trị đơn trung bình" :value="$money($s['average_order'])" icon="graph-up" /></div>
    <div class="col-6 col-xl-3"><x-ui.stat label="Giảm giá đã cho" :value="$money($s['discounts'])" icon="ticket-perforated" :hint="'Phí ship thu: '.$money($s['shipping'])" /></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <x-ui.card title="Doanh thu theo thời gian">
            <x-ui.chart id="salesChart" type="line" format="money" label="Biểu đồ doanh thu theo thời gian"
                        :labels="$data['series']->pluck('label')" :datasets="[['label' => 'Doanh thu', 'data' => $data['series']->pluck('revenue')]]" />
        </x-ui.card>
    </div>
    <div class="col-lg-4">
        <x-ui.card title="Đơn hàng theo trạng thái">
            @php($labels = \App\Http\Controllers\Admin\ReportController::statusLabels())
            <x-ui.chart id="statusChart" type="doughnut" label="Biểu đồ đơn hàng theo trạng thái"
                        :labels="array_values($labels)" :datasets="[['data' => array_values($data['statuses'])]]" />
        </x-ui.card>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <x-ui.card title="Doanh thu theo danh mục" flush>
            @if ($data['categories']->isEmpty())
                <x-ui.empty-state icon="diagram-3" title="Chưa có doanh thu trong kỳ" />
            @else
                <x-ui.table caption="Doanh thu theo danh mục">
                    <x-slot:head><th scope="col">Danh mục</th><th scope="col" class="text-end">SL bán</th><th scope="col" class="text-end">Doanh thu</th></x-slot:head>
                    @foreach ($data['categories'] as $row)
                        <tr><td>{{ $row->name }}</td><td class="text-end">{{ number_format($row->units) }}</td><td class="text-end text-nowrap">{{ $money($row->revenue) }}</td></tr>
                    @endforeach
                </x-ui.table>
            @endif
        </x-ui.card>
    </div>
    <div class="col-lg-6">
        <x-ui.card title="Số liệu theo kỳ" flush>
            <div style="max-height: 24rem; overflow: auto">
                <x-ui.table caption="Doanh thu và số đơn theo kỳ">
                    <x-slot:head><th scope="col">Kỳ</th><th scope="col" class="text-end">Đơn</th><th scope="col" class="text-end">Doanh thu</th></x-slot:head>
                    @foreach ($data['series']->reverse() as $row)
                        <tr><td>{{ $row['label'] }}</td><td class="text-end">{{ $row['orders'] }}</td><td class="text-end text-nowrap">{{ $money($row['revenue']) }}</td></tr>
                    @endforeach
                </x-ui.table>
            </div>
        </x-ui.card>
    </div>
</div>

@php($s = $data['summary'])

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><x-ui.stat label="Tổng khách hàng" :value="number_format($s['total'])" icon="people" /></div>
    <div class="col-6 col-xl-3"><x-ui.stat label="Khách mới trong kỳ" :value="number_format($s['new'])" icon="person-plus" /></div>
    <div class="col-6 col-xl-3"><x-ui.stat label="Khách có mua hàng" :value="number_format($s['buyers'])" icon="bag-check" /></div>
    <div class="col-6 col-xl-3"><x-ui.stat label="Khách mua lại" :value="number_format($s['repeat'])" icon="arrow-repeat" hint="Từ 2 đơn trở lên trong kỳ" /></div>
</div>

<x-ui.card title="Khách hàng mới" class="mb-3">
    <x-ui.chart id="customersChart" type="bar" label="Biểu đồ số khách hàng mới theo thời gian"
                :labels="$data['series']->pluck('label')" :datasets="[['label' => 'Khách mới', 'data' => $data['series']->pluck('customers')]]" />
</x-ui.card>

<x-ui.card title="Khách hàng chi tiêu nhiều nhất" flush>
    @if ($data['top']->isEmpty())
        <x-ui.empty-state icon="people" title="Chưa có đơn đã thanh toán trong kỳ" />
    @else
        <x-ui.table caption="Khách hàng chi tiêu nhiều nhất">
            <x-slot:head><th scope="col">#</th><th scope="col">Khách hàng</th><th scope="col" class="text-end">Số đơn</th><th scope="col" class="text-end">Chi tiêu</th></x-slot:head>
            @foreach ($data['top'] as $row)
                <tr><td>{{ $loop->iteration }}</td><td>{{ $row->name }}<div class="small text-body-secondary">{{ $row->email }}</div></td><td class="text-end">{{ $row->orders }}</td><td class="text-end text-nowrap">{{ $money($row->spent) }}</td></tr>
            @endforeach
        </x-ui.table>
    @endif
</x-ui.card>

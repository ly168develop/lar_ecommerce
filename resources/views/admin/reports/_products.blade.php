@php($top = $data['top'])

<x-ui.card title="Sản phẩm bán chạy" flush>
    @if ($top->isEmpty())
        <x-ui.empty-state icon="box-seam" title="Chưa có sản phẩm nào được bán trong kỳ" />
    @else
        <div class="p-3 border-bottom">
            <x-ui.chart id="topProductsChart" type="bar" label="Biểu đồ số lượng bán của các sản phẩm bán chạy" :height="280"
                        :labels="$top->take(10)->pluck('name')" :datasets="[['label' => 'Số lượng bán', 'data' => $top->take(10)->pluck('units')]]" />
        </div>
        <x-ui.table caption="Sản phẩm bán chạy">
            <x-slot:head><th scope="col">#</th><th scope="col">Sản phẩm</th><th scope="col">SKU</th><th scope="col" class="text-end">SL bán</th><th scope="col" class="text-end">Doanh thu</th></x-slot:head>
            @foreach ($top as $row)
                <tr>
                    <td>{{ $loop->iteration }}</td><td>{{ $row->name }}</td><td class="small text-body-secondary">{{ $row->sku }}</td>
                    <td class="text-end">{{ number_format($row->units) }}</td><td class="text-end text-nowrap">{{ $money($row->revenue) }}</td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
</x-ui.card>

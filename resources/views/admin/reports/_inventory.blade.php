@php($t = $data['totals'])

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><x-ui.stat label="Tổng số lượng tồn" :value="number_format($t['units'])" icon="boxes" /></div>
    <div class="col-6 col-xl-3"><x-ui.stat label="Giá trị tồn (giá vốn)" :value="$money($t['cost_value'])" icon="cash-stack" hint="Bỏ qua sản phẩm chưa có giá vốn" /></div>
    <div class="col-6 col-xl-3"><x-ui.stat label="Sắp hết hàng" :value="number_format($t['low'])" icon="exclamation-triangle" /></div>
    <div class="col-6 col-xl-3"><x-ui.stat label="Hết hàng" :value="number_format($t['out'])" icon="x-octagon" /></div>
</div>

<x-ui.card title="Chi tiết tồn kho" flush>
    @if ($data['total_rows'] > $data['rows']->count())
        <p class="small text-body-secondary px-3 pt-3 mb-0">Hiển thị {{ $data['rows']->count() }} dòng tồn thấp nhất trên tổng {{ number_format($data['total_rows']) }}. Xuất CSV để có đầy đủ.</p>
    @endif
    @if ($data['rows']->isEmpty())
        <x-ui.empty-state icon="boxes" title="Chưa có dữ liệu tồn kho" />
    @else
        <x-ui.table caption="Chi tiết tồn kho">
            <x-slot:head>
                <th scope="col">Sản phẩm</th><th scope="col" class="text-end">Tồn</th><th scope="col" class="text-end d-none d-md-table-cell">Giữ chỗ</th>
                <th scope="col" class="text-end">Khả dụng</th><th scope="col" class="text-end d-none d-lg-table-cell">Giá trị vốn</th><th scope="col">Tình trạng</th>
            </x-slot:head>
            @foreach ($data['rows'] as $row)
                <tr>
                    <td>{{ $row->name }}<div class="small text-body-secondary">{{ $row->sku }}</div></td>
                    <td class="text-end">{{ number_format($row->quantity) }}</td>
                    <td class="text-end d-none d-md-table-cell">{{ number_format($row->reserved) }}</td>
                    <td class="text-end">{{ number_format($row->available) }}</td>
                    <td class="text-end d-none d-lg-table-cell text-nowrap">{{ $money($row->cost_value) }}</td>
                    <td>
                        @if ($row->state === 'out')<x-ui.badge color="danger">Hết hàng</x-ui.badge>
                        @elseif ($row->state === 'low')<x-ui.badge color="warning">Sắp hết</x-ui.badge>
                        @else<x-ui.badge color="success">Ổn</x-ui.badge>@endif
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif
</x-ui.card>

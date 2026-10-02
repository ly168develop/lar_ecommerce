@extends('layouts.admin')

@section('title', 'Tồn kho')
@section('heading', 'Tồn kho')

@section('breadcrumb')
    <x-ui.breadcrumb :items="['Tổng quan' => route('admin.dashboard'), 'Tồn kho' => null]" />
@endsection

@section('content')
    <x-ui.tabs :items="[
        ['label' => 'Tất cả', 'href' => route('admin.inventory.index', array_filter(['q' => $filters['q'] ?? null])), 'active' => ! $low],
        ['label' => 'Sắp hết hàng', 'href' => route('admin.inventory.index', array_filter(['q' => $filters['q'] ?? null, 'low' => 1])), 'active' => $low],
    ]" />

    <x-ui.card flush>
        <x-slot:footer>{{ $inventories->links() }}</x-slot:footer>

        <form method="GET" class="p-3 border-bottom" role="search" data-no-loading>
            @if ($low)<input type="hidden" name="low" value="1">@endif
            <label for="q" class="visually-hidden">Tìm kiếm</label>
            <input id="q" name="q" type="search" class="form-control" placeholder="Tìm theo tên hoặc SKU…" value="{{ $filters['q'] ?? '' }}">
        </form>

        @if ($inventories->isEmpty())
            <x-ui.empty-state icon="boxes" :title="$low ? 'Không có mặt hàng nào sắp hết' : 'Không có dữ liệu tồn kho'" />
        @else
            <x-ui.table caption="Tồn kho">
                <x-slot:head>
                    <th scope="col">Sản phẩm</th><th scope="col" class="text-end">Tồn</th><th scope="col" class="text-end d-none d-md-table-cell">Giữ chỗ</th>
                    <th scope="col" class="text-end">Khả dụng</th><th scope="col" class="text-end d-none d-md-table-cell">Ngưỡng</th><th scope="col"><span class="visually-hidden">Thao tác</span></th>
                </x-slot:head>
                @foreach ($inventories as $inventory)
                    @php($available = $inventory->available())
                    @php($isLow = $available <= $inventory->low_stock_threshold)
                    <tr>
                        <td>
                            <div class="fw-medium">{{ $inventory->product->name }}@if ($inventory->variant) <span class="text-body-secondary">— {{ $inventory->variant->name }}</span>@endif</div>
                            <div class="small text-body-secondary">{{ $inventory->variant?->sku ?? $inventory->product->sku }}</div>
                        </td>
                        <td class="text-end">{{ number_format($inventory->quantity) }}</td>
                        <td class="text-end d-none d-md-table-cell">{{ number_format($inventory->reserved) }}</td>
                        <td class="text-end">
                            @if ($available === 0)<x-ui.badge color="danger">Hết hàng</x-ui.badge>
                            @elseif ($isLow)<x-ui.badge color="warning">{{ number_format($available) }} · sắp hết</x-ui.badge>
                            @else {{ number_format($available) }}
                            @endif
                        </td>
                        <td class="text-end d-none d-md-table-cell">{{ $inventory->low_stock_threshold }}</td>
                        <td class="text-end"><a href="{{ route('admin.inventory.show', $inventory) }}" class="btn btn-sm btn-outline-secondary">Chi tiết</a></td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
@endsection

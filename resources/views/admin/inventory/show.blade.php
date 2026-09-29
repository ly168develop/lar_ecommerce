@extends('layouts.admin')

@php($title = $inventory->product->name.($inventory->variant ? ' — '.$inventory->variant->name : ''))

@section('title', 'Tồn kho: '.$title)
@section('heading', 'Tồn kho')

@section('breadcrumb')
    <x-ui.breadcrumb :items="['Tổng quan' => route('admin.dashboard'), 'Tồn kho' => route('admin.inventory.index'), $title => null]" />
@endsection

@section('content')
    <div class="row g-3 mb-3">
        <div class="col-12"><h2 class="h5 mb-0">{{ $title }}</h2><div class="small text-body-secondary">{{ $inventory->variant?->sku ?? $inventory->product->sku }}</div></div>
        <div class="col-6 col-md-3"><x-ui.stat label="Tồn thực tế" :value="number_format($inventory->quantity)" icon="box" /></div>
        <div class="col-6 col-md-3"><x-ui.stat label="Giữ chỗ" :value="number_format($inventory->reserved)" icon="lock" /></div>
        <div class="col-6 col-md-3"><x-ui.stat label="Khả dụng" :value="number_format($inventory->available())" icon="check2-circle" /></div>
        <div class="col-6 col-md-3"><x-ui.stat label="Ngưỡng cảnh báo" :value="number_format($inventory->low_stock_threshold)" icon="exclamation-triangle" /></div>
    </div>

    @can('inventory.adjust')
        <div class="row g-3 mb-3">
            <div class="col-lg-4">
                <x-ui.card title="Nhập hàng" class="h-100">
                    <form method="POST" action="{{ route('admin.inventory.receive', $inventory) }}" novalidate>
                        @csrf
                        <x-ui.input name="quantity" type="number" id="receive-quantity" label="Số lượng nhập" min="1" required />
                        <x-ui.input name="note" id="receive-note" label="Ghi chú" hint="VD: số phiếu nhập, nhà cung cấp." />
                        <x-ui.button>Nhập kho</x-ui.button>
                    </form>
                </x-ui.card>
            </div>
            <div class="col-lg-4">
                <x-ui.card title="Điều chỉnh (kiểm kê)" class="h-100">
                    <form method="POST" action="{{ route('admin.inventory.adjust', $inventory) }}" novalidate>
                        @csrf
                        <x-ui.input name="new_quantity" type="number" id="adjust-quantity" label="Tồn thực tế mới" :value="$inventory->quantity" min="0" required />
                        <x-ui.input name="reason" id="adjust-reason" label="Lý do" hint="Bắt buộc, VD: kiểm kê, hàng hỏng." required />
                        <x-ui.button variant="outline-primary">Điều chỉnh</x-ui.button>
                    </form>
                </x-ui.card>
            </div>
            <div class="col-lg-4">
                <x-ui.card title="Ngưỡng cảnh báo" class="h-100">
                    <form method="POST" action="{{ route('admin.inventory.threshold', $inventory) }}" novalidate>
                        @csrf @method('PATCH')
                        <x-ui.input name="low_stock_threshold" type="number" id="threshold" label="Cảnh báo khi khả dụng ≤" :old="false" :value="$inventory->low_stock_threshold" min="0" required />
                        <x-ui.button variant="outline-secondary">Lưu ngưỡng</x-ui.button>
                    </form>
                </x-ui.card>
            </div>
        </div>
    @endcan

    <x-ui.card title="Lịch sử" flush>
        <x-slot:footer>{{ $transactions->links() }}</x-slot:footer>
        @if ($transactions->isEmpty())
            <x-ui.empty-state icon="clock-history" title="Chưa có giao dịch kho" />
        @else
            <x-ui.table caption="Lịch sử giao dịch kho">
                <x-slot:head>
                    <th scope="col">Thời gian</th><th scope="col">Loại</th><th scope="col" class="text-end">Thay đổi</th>
                    <th scope="col" class="text-end">Sau đó</th><th scope="col">Ghi chú</th><th scope="col" class="d-none d-md-table-cell">Người thực hiện</th>
                </x-slot:head>
                @foreach ($transactions as $tx)
                    <tr>
                        <td class="text-nowrap small">{{ $tx->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $tx->type->label() }}</td>
                        <td class="text-end {{ $tx->quantity_change < 0 ? 'text-danger' : 'text-success' }}">{{ $tx->quantity_change > 0 ? '+' : '' }}{{ $tx->quantity_change }}</td>
                        <td class="text-end">{{ $tx->quantity_after }}</td>
                        <td class="small">{{ $tx->note }}</td>
                        <td class="d-none d-md-table-cell small text-body-secondary">{{ $tx->creator?->name ?? '—' }}</td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
@endsection

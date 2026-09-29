@extends('layouts.admin')

@section('title', 'Mã giảm giá')
@section('heading', 'Mã giảm giá')

@section('breadcrumb')
    <x-ui.breadcrumb :items="['Tổng quan' => route('admin.dashboard'), 'Mã giảm giá' => null]" />
@endsection

@section('content')
    <x-ui.card flush>
        <x-slot:actions>
            @can('coupons.create')
                <x-ui.button :href="route('admin.coupons.create')" class="btn-sm"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Thêm mã</x-ui.button>
            @endcan
        </x-slot:actions>
        <x-slot:footer>{{ $coupons->links() }}</x-slot:footer>

        @if ($coupons->isEmpty())
            <x-ui.empty-state icon="ticket-perforated" title="Chưa có mã giảm giá" />
        @else
            <x-ui.table caption="Danh sách mã giảm giá">
                <x-slot:head>
                    <th scope="col">Mã</th><th scope="col">Giá trị</th><th scope="col" class="text-end">Đã dùng</th>
                    <th scope="col" class="d-none d-md-table-cell">Hiệu lực</th><th scope="col">Trạng thái</th><th scope="col"><span class="visually-hidden">Thao tác</span></th>
                </x-slot:head>
                @foreach ($coupons as $coupon)
                    <tr>
                        <td><code class="fs-6">{{ $coupon->code }}</code></td>
                        <td>{{ $coupon->type === \App\Enums\CouponType::Percent ? $coupon->value.'%' : \App\Helpers\Money::format($coupon->value) }}</td>
                        <td class="text-end">{{ $coupon->used_count }}@if ($coupon->usage_limit) / {{ $coupon->usage_limit }}@endif</td>
                        <td class="d-none d-md-table-cell small text-body-secondary">
                            {{ $coupon->starts_at?->format('d/m/Y') ?? '—' }} → {{ $coupon->ends_at?->format('d/m/Y') ?? '∞' }}
                        </td>
                        <td>
                            @if (! $coupon->is_active)<x-ui.badge>Tắt</x-ui.badge>
                            @elseif ($coupon->ends_at && $coupon->ends_at->isPast())<x-ui.badge color="dark">Hết hạn</x-ui.badge>
                            @elseif ($coupon->starts_at && $coupon->starts_at->isFuture())<x-ui.badge color="info">Chưa bắt đầu</x-ui.badge>
                            @else<x-ui.badge color="success">Đang chạy</x-ui.badge>@endif
                        </td>
                        <td class="text-end text-nowrap">
                            @can('coupons.update')<a href="{{ route('admin.coupons.edit', $coupon) }}" class="btn btn-sm btn-outline-secondary">Sửa</a>@endcan
                            @can('coupons.delete')
                                <button type="button" class="btn btn-sm btn-outline-danger" data-confirm
                                        data-action="{{ route('admin.coupons.destroy', $coupon) }}" data-method="DELETE"
                                        data-message="Xoá mã {{ $coupon->code }}? Đơn đã dùng mã vẫn được giữ nguyên." data-confirm-label="Xoá">Xoá</button>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
@endsection

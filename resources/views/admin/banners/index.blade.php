@extends('layouts.admin')

@section('title', 'Banner')
@section('heading', 'Banner trang chủ')

@section('breadcrumb')
    <x-ui.breadcrumb :items="['Tổng quan' => route('admin.dashboard'), 'Banner' => null]" />
@endsection

@section('content')
    <x-ui.card flush>
        <x-slot:actions>
            @can('banners.create')
                <x-ui.button :href="route('admin.banners.create')" class="btn-sm"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Thêm banner</x-ui.button>
            @endcan
        </x-slot:actions>
        <x-slot:footer>{{ $banners->links() }}</x-slot:footer>

        @if ($banners->isEmpty())
            <x-ui.empty-state icon="images" title="Chưa có banner" text="Trang chủ đang dùng phần giới thiệu mặc định." />
        @else
            <x-ui.table caption="Danh sách banner">
                <x-slot:head>
                    <th scope="col">Banner</th><th scope="col" class="d-none d-md-table-cell">Hiệu lực</th><th scope="col" class="text-end">Thứ tự</th>
                    <th scope="col">Trạng thái</th><th scope="col"><span class="visually-hidden">Thao tác</span></th>
                </x-slot:head>
                @foreach ($banners as $banner)
                    @php($live = $banner->is_active && (! $banner->starts_at || $banner->starts_at->isPast()) && (! $banner->ends_at || $banner->ends_at->isFuture()))
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                @if ($banner->image)
                                    <img src="{{ \App\Helpers\Media::url($banner->image) }}" alt="" class="rounded" style="width: 6rem; height: 3rem; object-fit: cover">
                                @else
                                    <span class="rounded bg-body-secondary d-inline-flex align-items-center justify-content-center text-body-secondary" style="width: 6rem; height: 3rem"><i class="bi bi-image" aria-hidden="true"></i></span>
                                @endif
                                <div><div class="fw-medium">{{ $banner->title }}</div><div class="small text-body-secondary text-truncate" style="max-width: 16rem">{{ $banner->link }}</div></div>
                            </div>
                        </td>
                        <td class="d-none d-md-table-cell small text-body-secondary">{{ $banner->starts_at?->format('d/m/Y') ?? '—' }} → {{ $banner->ends_at?->format('d/m/Y') ?? '∞' }}</td>
                        <td class="text-end">{{ $banner->sort_order }}</td>
                        <td><x-ui.badge :color="$live ? 'success' : 'secondary'">{{ $live ? 'Đang hiển thị' : ($banner->is_active ? 'Ngoài thời gian' : 'Tắt') }}</x-ui.badge></td>
                        <td class="text-end text-nowrap">
                            @can('banners.update')<a href="{{ route('admin.banners.edit', $banner) }}" class="btn btn-sm btn-outline-secondary">Sửa</a>@endcan
                            @can('banners.delete')
                                <button type="button" class="btn btn-sm btn-outline-danger" data-confirm data-action="{{ route('admin.banners.destroy', $banner) }}"
                                        data-method="DELETE" data-message="Xoá banner “{{ $banner->title }}”?" data-confirm-label="Xoá">Xoá</button>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
@endsection

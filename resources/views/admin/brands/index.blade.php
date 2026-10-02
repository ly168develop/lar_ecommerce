@extends('layouts.admin')

@section('title', 'Thương hiệu')
@section('heading', 'Thương hiệu')

@section('breadcrumb')
    <x-ui.breadcrumb :items="['Tổng quan' => route('admin.dashboard'), 'Thương hiệu' => null]" />
@endsection

@section('content')
    <x-ui.tabs :items="[
        ['label' => 'Đang dùng', 'href' => route('admin.brands.index'), 'active' => ! $trashed],
        ['label' => 'Đã xoá', 'href' => route('admin.brands.index', ['trashed' => 1]), 'active' => $trashed],
    ]" />

    <x-ui.card flush>
        <x-slot:actions>
            @can('brands.create')
                <x-ui.button :href="route('admin.brands.create')" class="btn-sm"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Thêm thương hiệu</x-ui.button>
            @endcan
        </x-slot:actions>
        <x-slot:footer>{{ $brands->links() }}</x-slot:footer>

        <form method="GET" class="p-3 border-bottom" role="search" data-no-loading>
            @if ($trashed)<input type="hidden" name="trashed" value="1">@endif
            <label for="q" class="visually-hidden">Tìm thương hiệu</label>
            <input id="q" name="q" type="search" class="form-control" placeholder="Tìm theo tên…" value="{{ $term }}">
        </form>

        @if ($brands->isEmpty())
            <x-ui.empty-state icon="award" :title="$term !== '' ? 'Không tìm thấy thương hiệu' : ($trashed ? 'Không có thương hiệu đã xoá' : 'Chưa có thương hiệu')" />
        @else
            <x-ui.table caption="Danh sách thương hiệu">
                <x-slot:head>
                    <th scope="col">Thương hiệu</th><th scope="col" class="text-end">Sản phẩm</th><th scope="col">Trạng thái</th>
                    <th scope="col"><span class="visually-hidden">Thao tác</span></th>
                </x-slot:head>
                @foreach ($brands as $brand)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                @if ($brand->logo)<img src="{{ \App\Helpers\Media::url($brand->logo) }}" alt="" class="thumb">@endif
                                <div><div class="fw-medium">{{ $brand->name }}</div><div class="small text-body-secondary">{{ $brand->slug }}</div></div>
                            </div>
                        </td>
                        <td class="text-end">{{ $brand->products_count }}</td>
                        <td><x-ui.badge :color="$brand->status->color()">{{ $brand->status->label() }}</x-ui.badge></td>
                        <td class="text-end text-nowrap">
                            @if ($trashed)
                                @can('brands.restore')
                                    <form method="POST" action="{{ route('admin.brands.restore', $brand) }}" class="d-inline">@csrf
                                        <button class="btn btn-sm btn-outline-secondary" type="submit">Khôi phục</button>
                                    </form>
                                @endcan
                            @else
                                @can('brands.update')
                                    <a href="{{ route('admin.brands.edit', $brand) }}" class="btn btn-sm btn-outline-secondary">Sửa</a>
                                @endcan
                                @can('brands.delete')
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-confirm
                                            data-action="{{ route('admin.brands.destroy', $brand) }}" data-method="DELETE"
                                            data-message="Xoá thương hiệu “{{ $brand->name }}”?" data-confirm-label="Xoá">Xoá</button>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
@endsection

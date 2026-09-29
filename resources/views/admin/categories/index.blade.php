@extends('layouts.admin')

@section('title', 'Danh mục')
@section('heading', 'Danh mục')

@section('breadcrumb')
    <x-ui.breadcrumb :items="['Tổng quan' => route('admin.dashboard'), 'Danh mục' => null]" />
@endsection

@section('content')
    <x-ui.tabs :items="[
        ['label' => 'Đang dùng', 'href' => route('admin.categories.index'), 'active' => ! $trashed],
        ['label' => 'Đã xoá', 'href' => route('admin.categories.index', ['trashed' => 1]), 'active' => $trashed],
    ]" />

    <x-ui.card flush>
        <x-slot:actions>
            @can('categories.create')
                <x-ui.button :href="route('admin.categories.create')" class="btn-sm"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Thêm danh mục</x-ui.button>
            @endcan
        </x-slot:actions>

        @if ($categories->isEmpty())
            <x-ui.empty-state icon="diagram-3" :title="$trashed ? 'Không có danh mục đã xoá' : 'Chưa có danh mục'" :text="$trashed ? null : 'Tạo danh mục đầu tiên để phân loại sản phẩm.'" />
        @else
            <x-ui.table caption="Danh sách danh mục">
                <x-slot:head>
                    <th scope="col">Tên</th><th scope="col">Slug</th><th scope="col" class="text-end">Sản phẩm</th>
                    <th scope="col">Trạng thái</th><th scope="col" class="d-none d-md-table-cell text-end">Thứ tự</th><th scope="col"><span class="visually-hidden">Thao tác</span></th>
                </x-slot:head>
                @foreach ($categories as $category)
                    <tr>
                        <td>
                            <span style="padding-left: {{ ($trashed ? 0 : ($category->depth - 1)) * 1.25 }}rem">
                                @if (! $trashed && $category->depth > 1)<span class="text-body-tertiary" aria-hidden="true">└ </span>@endif
                                <span class="fw-medium">{{ $category->name }}</span>
                            </span>
                        </td>
                        <td class="text-body-secondary small">{{ $category->slug }}</td>
                        <td class="text-end">{{ $category->products_count }}</td>
                        <td><x-ui.badge :color="$category->status->color()">{{ $category->status->label() }}</x-ui.badge></td>
                        <td class="d-none d-md-table-cell text-end">{{ $category->sort_order }}</td>
                        <td class="text-end text-nowrap">
                            @if ($trashed)
                                @can('categories.restore')
                                    <form method="POST" action="{{ route('admin.categories.restore', $category) }}" class="d-inline">@csrf
                                        <button class="btn btn-sm btn-outline-secondary" type="submit">Khôi phục</button>
                                    </form>
                                @endcan
                            @else
                                @can('categories.update')
                                    <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-sm btn-outline-secondary">Sửa</a>
                                @endcan
                                @can('categories.delete')
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-confirm
                                            data-action="{{ route('admin.categories.destroy', $category) }}" data-method="DELETE"
                                            data-message="Xoá danh mục “{{ $category->name }}”?" data-confirm-label="Xoá">Xoá</button>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
@endsection

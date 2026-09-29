@extends('layouts.admin')

@section('title', 'Vai trò & quyền')
@section('heading', 'Vai trò & quyền')

@section('breadcrumb')
    <x-ui.breadcrumb :items="['Tổng quan' => route('admin.dashboard'), 'Vai trò & quyền' => null]" />
@endsection

@section('content')
    <x-ui.card flush>
        <x-ui.table caption="Danh sách vai trò">
            <x-slot:head>
                <th scope="col">Vai trò</th><th scope="col">Mô tả</th><th scope="col" class="text-end">Người dùng</th>
                <th scope="col" class="text-end">Quyền</th><th scope="col"><span class="visually-hidden">Thao tác</span></th>
            </x-slot:head>
            @foreach ($roles as $role)
                <tr>
                    <td class="fw-medium">{{ $role->name }} @if ($role->is_system)<x-ui.badge>Hệ thống</x-ui.badge>@endif</td>
                    <td class="text-body-secondary">{{ $role->description }}</td>
                    <td class="text-end">{{ $role->users_count }}</td>
                    <td class="text-end">{{ $role->slug === 'admin' ? 'Tất cả' : $role->permissions_count }}</td>
                    <td class="text-end">
                        <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-sm btn-outline-secondary">{{ $role->slug === 'admin' ? 'Xem' : 'Chỉnh sửa' }}</a>
                    </td>
                </tr>
            @endforeach
        </x-ui.table>
    </x-ui.card>
@endsection

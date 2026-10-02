@extends('layouts.admin')

@section('title', 'Người dùng')
@section('heading', 'Người dùng')

@section('breadcrumb')
    <x-ui.breadcrumb :items="['Tổng quan' => route('admin.dashboard'), 'Người dùng' => null]" />
@endsection

@section('content')
    <x-ui.card flush>
        <x-slot:actions>
            @can('users.create')
                <x-ui.button :href="route('admin.users.create')" class="btn-sm"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Thêm người dùng</x-ui.button>
            @endcan
        </x-slot:actions>
        <x-slot:footer>{{ $users->links() }}</x-slot:footer>

        <form method="GET" class="row g-2 m-0 p-3 border-bottom" role="search" data-no-loading>
            <div class="col-md-5">
                <label for="q" class="visually-hidden">Tìm kiếm</label>
                <input id="q" name="q" type="search" class="form-control" placeholder="Tìm theo tên, email, điện thoại…" value="{{ $filters['q'] ?? '' }}">
            </div>
            <div class="col-6 col-md-3">
                <label for="role" class="visually-hidden">Vai trò</label>
                <select id="role" name="role" class="form-select">
                    <option value="">Mọi vai trò</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->slug }}" @selected(($filters['role'] ?? '') === $role->slug)>{{ $role->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="status" class="visually-hidden">Trạng thái</label>
                <select id="status" name="status" class="form-select">
                    <option value="">Mọi trạng thái</option>
                    @foreach (\App\Enums\UserStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-grid"><button class="btn btn-outline-secondary" type="submit">Lọc</button></div>
        </form>

        @if ($users->isEmpty())
            <x-ui.empty-state icon="people" title="Không tìm thấy người dùng" text="Thử đổi từ khoá hoặc bộ lọc.">
                <x-ui.button variant="outline-secondary" :href="route('admin.users.index')" class="btn-sm">Xoá bộ lọc</x-ui.button>
            </x-ui.empty-state>
        @else
            <x-ui.table caption="Danh sách người dùng">
                <x-slot:head>
                    <th scope="col">Người dùng</th><th scope="col">Vai trò</th><th scope="col">Trạng thái</th>
                    <th scope="col" class="d-none d-md-table-cell">Đăng nhập gần nhất</th><th scope="col"><span class="visually-hidden">Thao tác</span></th>
                </x-slot:head>
                @foreach ($users as $user)
                    <tr>
                        <td>
                            <div class="fw-medium">{{ $user->name }}</div>
                            <div class="small text-body-secondary">{{ $user->email }}</div>
                        </td>
                        <td>{{ $user->roles->pluck('name')->join(', ') ?: '—' }}</td>
                        <td><x-ui.badge :color="$user->status->color()">{{ $user->status->label() }}</x-ui.badge></td>
                        <td class="d-none d-md-table-cell text-body-secondary small">{{ $user->last_login_at?->diffForHumans() ?? '—' }}</td>
                        <td class="text-end">
                            <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-outline-secondary">
                                {{ auth()->user()->can('update', $user) ? 'Sửa' : 'Xem' }}
                            </a>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
@endsection

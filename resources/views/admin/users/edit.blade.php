@extends('layouts.admin')

@section('title', $user->name)
@section('heading', $user->name)

@section('breadcrumb')
    <x-ui.breadcrumb :items="['Tổng quan' => route('admin.dashboard'), 'Người dùng' => route('admin.users.index'), $user->name => null]" />
@endsection

@section('content')
    @php($me = auth()->user())
    <div class="row g-3">
        <div class="col-lg-6">
            <x-ui.card title="Thông tin">
                <form method="POST" action="{{ route('admin.users.update', $user) }}" novalidate>
                    @csrf
                    @method('PUT')
                    @include('admin.users._form')
                    @can('update', $user)
                        <x-ui.button>Lưu thay đổi</x-ui.button>
                    @else
                        <p class="small text-body-secondary mb-0">Bạn chỉ có quyền xem thông tin này.</p>
                    @endcan
                </form>
            </x-ui.card>
        </div>

        <div class="col-lg-6">
            <x-ui.card title="Trạng thái tài khoản" class="mb-3">
                <p class="mb-3">
                    Hiện tại: <x-ui.badge :color="$user->status->color()">{{ $user->status->label() }}</x-ui.badge>
                    @if ($user->email_verified_at)
                        <span class="text-body-secondary small ms-2">Email đã xác minh</span>
                    @else
                        <span class="text-warning-emphasis small ms-2">Email chưa xác minh</span>
                    @endif
                </p>
                @can('block', $user)
                    @if ($user->is($me))
                        <p class="small text-body-secondary mb-0">Bạn không thể khoá chính mình.</p>
                    @elseif ($user->isActive())
                        <button type="button" class="btn btn-outline-danger" data-confirm
                                data-action="{{ route('admin.users.status', $user) }}" data-method="PATCH" data-status="blocked"
                                data-message="Khoá tài khoản {{ $user->email }}? Người dùng sẽ bị đăng xuất và không thể đăng nhập." data-confirm-label="Khoá tài khoản">
                            Khoá tài khoản
                        </button>
                    @else
                        <button type="button" class="btn btn-outline-success" data-confirm
                                data-action="{{ route('admin.users.status', $user) }}" data-method="PATCH" data-status="active"
                                data-message="Mở khoá tài khoản {{ $user->email }}?" data-confirm-label="Mở khoá">
                            Mở khoá tài khoản
                        </button>
                    @endif
                @endcan
            </x-ui.card>

            @if ($me->isAdmin() && ! $user->is($me))
                <x-ui.card title="Vùng nguy hiểm" class="border-danger-subtle">
                    <p class="small text-body-secondary">Xoá tài khoản sẽ đăng xuất người dùng ngay. Đơn hàng cũ vẫn được giữ lại.</p>
                    <button type="button" class="btn btn-danger" data-confirm
                            data-action="{{ route('admin.users.destroy', $user) }}" data-method="DELETE"
                            data-message="Xoá người dùng {{ $user->email }}?" data-confirm-label="Xoá người dùng">
                        Xoá người dùng
                    </button>
                </x-ui.card>
            @endif
        </div>
    </div>
@endsection

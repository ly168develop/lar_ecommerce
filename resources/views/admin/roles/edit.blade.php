@extends('layouts.admin')

@section('title', 'Quyền của '.$role->name)
@section('heading', 'Quyền: '.$role->name)

@section('breadcrumb')
    <x-ui.breadcrumb :items="['Tổng quan' => route('admin.dashboard'), 'Vai trò & quyền' => route('admin.roles.index'), $role->name => null]" />
@endsection

@section('content')
    @php($locked = $role->slug === 'admin')
    @if ($locked)
        <x-ui.alert type="info">Quản trị viên luôn có toàn quyền hệ thống nên không thể chỉnh sửa.</x-ui.alert>
    @endif

    <form method="POST" action="{{ route('admin.roles.update', $role) }}">
        @csrf
        @method('PUT')
        <div class="row g-3">
            @foreach ($permissionGroups as $group => $permissions)
                <div class="col-md-6 col-xl-4">
                    <x-ui.card :title="\Illuminate\Support\Str::headline($group)" class="h-100">
                        @foreach ($permissions as $permission)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $permission->id }}"
                                       id="perm-{{ $permission->id }}" @checked($locked || in_array($permission->id, old('permissions', $granted))) @disabled($locked)>
                                <label class="form-check-label" for="perm-{{ $permission->id }}">
                                    <code>{{ $permission->slug }}</code>
                                </label>
                            </div>
                        @endforeach
                    </x-ui.card>
                </div>
            @endforeach
        </div>
        @unless ($locked)
            <div class="mt-3"><x-ui.button>Lưu quyền</x-ui.button></div>
        @endunless
    </form>
@endsection

@php
    $editing = isset($user);
    $currentRoleId = $editing ? $user->roles->first()?->id : null;
    $readonly = $editing && ! auth()->user()->can('update', $user);
@endphp

<fieldset @disabled($readonly)>
    <x-ui.input name="name" label="Họ và tên" :value="$user->name ?? null" autocomplete="off" required />
    <x-ui.input name="email" type="email" label="Email" autocomplete="off" :value="$user->email ?? null" required />
    <x-ui.input name="phone" type="tel" label="Số điện thoại" autocomplete="off" :value="$user->phone ?? null" inputmode="tel" />
    <x-ui.select name="role_id" label="Vai trò" required>
        @foreach ($roles as $role)
            <option value="{{ $role->id }}" @selected((int) old('role_id', $currentRoleId) === $role->id)>{{ $role->name }}</option>
        @endforeach
    </x-ui.select>
    <x-ui.input name="password" type="password" :label="$editing ? 'Mật khẩu mới' : 'Mật khẩu'" autocomplete="new-password"
                :hint="$editing ? 'Để trống nếu không đổi.' : 'Tối thiểu 8 ký tự, gồm chữ và số.'" :required="! $editing" />
    <x-ui.input name="password_confirmation" type="password" label="Nhập lại mật khẩu" autocomplete="new-password" :required="! $editing" />
</fieldset>

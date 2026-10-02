@extends('layouts.account')

@section('title', 'Tài khoản')
@section('robots', 'noindex,nofollow')

@section('account-content')
    <h1 class="h3 mb-3">Tài khoản của tôi</h1>

    @unless ($user->hasVerifiedEmail())
        <x-ui.alert type="warning">
            Email của bạn chưa được xác minh, nên chưa thể đặt hàng.
            <a href="{{ route('verification.notice') }}">Xác minh ngay</a>
        </x-ui.alert>
    @endunless

    <x-ui.card title="Thông tin cá nhân" class="mb-3">
        <form method="POST" action="{{ route('account.profile.update') }}" novalidate>
            @csrf @method('PUT')
            <x-ui.input name="name" label="Họ và tên" :value="$user->name" autocomplete="name" required />
            <x-ui.input name="phone" type="tel" label="Số điện thoại" :value="$user->phone" autocomplete="tel" inputmode="tel" />
            <div class="mb-3">
                <label for="account-email" class="form-label">Email</label>
                <input id="account-email" type="email" class="form-control" value="{{ $user->email }}" disabled aria-describedby="account-email-hint">
                <div id="account-email-hint" class="form-text">Email dùng để đăng nhập nên không thay đổi tại đây.</div>
            </div>
            <x-ui.button>Lưu thay đổi</x-ui.button>
        </form>
    </x-ui.card>

    <x-ui.card title="Đổi mật khẩu" class="mb-3">
        @if ($hasSocialLogin)
            <p class="small text-body-secondary">Bạn có thể đã đăng nhập bằng Google và chưa đặt mật khẩu. Nếu vậy, hãy dùng <a href="{{ route('password.request') }}">Quên mật khẩu</a> để tạo mật khẩu đầu tiên.</p>
        @endif
        <form method="POST" action="{{ route('account.password.update') }}" novalidate>
            @csrf @method('PUT')
            <x-ui.input name="current_password" type="password" label="Mật khẩu hiện tại" autocomplete="current-password" required />
            <x-ui.input name="password" type="password" label="Mật khẩu mới" autocomplete="new-password" hint="Tối thiểu 8 ký tự, gồm chữ và số." required />
            <x-ui.input name="password_confirmation" type="password" label="Nhập lại mật khẩu mới" autocomplete="new-password" required />
            <x-ui.button>Đổi mật khẩu</x-ui.button>
        </form>
    </x-ui.card>

    @if ($recentOrders->isNotEmpty())
        <x-ui.card title="Đơn hàng gần đây" flush>
            <x-slot:actions><a href="{{ route('orders.index') }}" class="small">Xem tất cả</a></x-slot:actions>
            <ul class="list-group list-group-flush">
                @foreach ($recentOrders as $order)
                    <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <a href="{{ route('orders.show', $order) }}" class="fw-medium">{{ $order->code }}</a>
                            <div class="small text-body-secondary">{{ $order->placed_at?->format('d/m/Y') }}</div>
                        </div>
                        <x-ui.badge :color="$order->status->color()">{{ $order->status->label() }}</x-ui.badge>
                        <span class="text-nowrap">{{ \App\Helpers\Money::format($order->grand_total) }}</span>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
    @endif
@endsection
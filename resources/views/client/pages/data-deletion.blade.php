@extends('layouts.client')

@section('title', 'Yêu cầu xoá dữ liệu')
@section('description', 'Cách yêu cầu xoá tài khoản và dữ liệu cá nhân của bạn.')

@section('content')
    @php($email = \App\Helpers\Settings::get('store.email'))

    <article class="mx-auto" style="max-width: 46rem">
        <h1 class="h2 mb-3">Yêu cầu xoá dữ liệu</h1>

        <p>Bạn có thể yêu cầu xoá tài khoản và dữ liệu cá nhân của mình bất cứ lúc nào, kể cả khi bạn đăng nhập bằng Google hoặc Facebook.</p>

        <h2 class="h5 mt-4">Cách thực hiện</h2>
        <ol>
            <li>
                Gửi email
                @if ($email)đến <a href="mailto:{{ $email }}?subject=Yêu cầu xoá dữ liệu">{{ $email }}</a>@else đến địa chỉ liên hệ của cửa hàng @endif
                với tiêu đề "Yêu cầu xoá dữ liệu", từ chính địa chỉ email đã dùng để đăng ký (hoặc đăng nhập bằng Google/Facebook).
            </li>
            <li>Chúng tôi sẽ xác nhận danh tính của bạn qua email đó.</li>
            <li>Trong vòng 30 ngày, chúng tôi xoá tài khoản, địa chỉ giao hàng, danh sách yêu thích và các liên kết với Google/Facebook.</li>
        </ol>

        <h2 class="h5 mt-4">Dữ liệu có thể được giữ lại</h2>
        <p>Thông tin đơn hàng đã hoàn tất có thể được giữ ở dạng ẩn danh trong thời gian pháp luật yêu cầu (kế toán, thuế).</p>

        <h2 class="h5 mt-4">Thu hồi quyền truy cập từ Facebook / Google</h2>
        <p>Bạn cũng có thể tự gỡ ứng dụng khỏi tài khoản của mình: Facebook → Cài đặt → <em>Ứng dụng và trang web</em>; Google → Tài khoản Google → <em>Bảo mật → Kết nối của bên thứ ba</em>.</p>

        <p class="mt-4">Xem thêm <a href="{{ route('privacy') }}">Chính sách bảo mật</a>.</p>
    </article>
@endsection

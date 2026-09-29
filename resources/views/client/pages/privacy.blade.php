@extends('layouts.client')

@section('title', 'Chính sách bảo mật')
@section('description', 'Cách '.\App\Helpers\Settings::get('store.name').' thu thập, sử dụng và bảo vệ thông tin cá nhân của bạn.')

@section('content')
    @php($store = \App\Helpers\Settings::get('store.name'))
    @php($email = \App\Helpers\Settings::get('store.email'))

    <article class="mx-auto" style="max-width: 46rem">
        <h1 class="h2 mb-1">Chính sách bảo mật</h1>
        <p class="text-body-secondary">Cập nhật lần cuối: {{ now()->format('d/m/Y') }}</p>

        <p>{{ $store }} ("chúng tôi") tôn trọng quyền riêng tư của bạn. Trang này giải thích chúng tôi thu thập thông tin gì, dùng vào việc gì và bạn có những quyền nào.</p>

        <h2 class="h5 mt-4">1. Thông tin chúng tôi thu thập</h2>
        <ul>
            <li><strong>Thông tin tài khoản:</strong> họ tên, email, số điện thoại và mật khẩu (được mã hoá một chiều) khi bạn đăng ký.</li>
            <li><strong>Đăng nhập bằng Google hoặc Facebook:</strong> chúng tôi chỉ nhận mã định danh tài khoản, họ tên và địa chỉ email mà bạn cho phép chia sẻ. Chúng tôi không đăng bài, không đọc danh sách bạn bè và không truy cập dữ liệu nào khác trên tài khoản của bạn.</li>
            <li><strong>Thông tin đặt hàng:</strong> địa chỉ giao hàng, sản phẩm đã mua, phương thức thanh toán và trạng thái thanh toán. Chúng tôi không lưu số thẻ; việc thanh toán do cổng thanh toán xử lý.</li>
            <li><strong>Dữ liệu kỹ thuật:</strong> địa chỉ IP, loại trình duyệt và cookie phiên cần thiết để đăng nhập và giữ giỏ hàng.</li>
        </ul>

        <h2 class="h5 mt-4">2. Mục đích sử dụng</h2>
        <ul>
            <li>Tạo và quản lý tài khoản, xử lý và giao đơn hàng, hỗ trợ đổi trả.</li>
            <li>Gửi thông báo về đơn hàng và các thông tin liên quan đến tài khoản.</li>
            <li>Ngăn chặn gian lận và bảo mật hệ thống.</li>
        </ul>
        <p>Chúng tôi không bán thông tin cá nhân của bạn.</p>

        <h2 class="h5 mt-4">3. Chia sẻ thông tin</h2>
        <p>Thông tin chỉ được chia sẻ với đơn vị vận chuyển và cổng thanh toán ở mức cần thiết để hoàn tất đơn hàng, hoặc khi pháp luật yêu cầu.</p>

        <h2 class="h5 mt-4">4. Thời gian lưu trữ</h2>
        <p>Thông tin tài khoản được giữ cho đến khi bạn yêu cầu xoá. Dữ liệu đơn hàng có thể được giữ thêm theo quy định về kế toán và thuế.</p>

        <h2 class="h5 mt-4">5. Quyền của bạn</h2>
        <p>Bạn có quyền xem, chỉnh sửa và yêu cầu xoá thông tin cá nhân của mình. Xem hướng dẫn tại trang <a href="{{ route('data-deletion') }}">Yêu cầu xoá dữ liệu</a>.</p>

        <h2 class="h5 mt-4">6. Liên hệ</h2>
        <p>
            Mọi câu hỏi về quyền riêng tư, vui lòng liên hệ
            @if ($email)<a href="mailto:{{ $email }}">{{ $email }}</a>@else chúng tôi qua thông tin ở cuối trang @endif.
        </p>
    </article>
@endsection

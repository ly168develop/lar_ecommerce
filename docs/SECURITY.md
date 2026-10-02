# Bảo mật (Security)

Tài liệu này ghi lại các biện pháp bảo mật đã áp dụng, cách kiểm chứng, các giới hạn đã biết và việc cần làm khi triển khai.
Rà soát gần nhất: 02/10/2026 (Phase 14). Mọi biện pháp có test trong `tests/Feature/Security` hoặc test của từng module.

## 1. Tóm tắt

| Nhóm rủi ro (OWASP) | Biện pháp | Kiểm chứng |
|---|---|---|
| Kiểm soát truy cập | Mọi route ghi của admin đi qua `auth, active, staff` + `can:<permission>`; policy cho dữ liệu của chính người dùng (đơn, địa chỉ, đánh giá, thông báo); RBAC với `Gate::before`; chỉ quản trị viên mới sửa/chặn quản trị viên | `AuthorizationTest`, `CustomerOrderActionsTest`, `AccessControlTest` |
| Leo thang đặc quyền | Chỉ gán được vai trò có quyền ⊆ quyền của người gán (`UserSafeguards::assertCanAssign`); không tự đổi vai trò mình; luôn còn ít nhất một admin | `AccessControlTest` |
| Xác thực | Mật khẩu băm (bcrypt), chính sách mật khẩu (8 ký tự, chữ + số; production kiểm tra rò rỉ), giới hạn đăng nhập 5 lần/phút, đổi session ID khi đăng nhập, tài khoản bị khoá bị đăng xuất ngay, phản hồi "quên mật khẩu" không lộ email có tồn tại hay không | `AuthenticationTest`, `PasswordResetTest` |
| Đăng nhập mạng xã hội | Chỉ liên kết vào tài khoản có email **đã xác minh**; Google phải báo `email_verified`; từ chối tài khoản bị khoá/xoá; lỗi bên thứ ba không lộ chi tiết | `SocialLoginTest` |
| Injection | Eloquent/Query Builder với tham số ràng buộc; tìm kiếm là LIKE có escape; sắp xếp theo danh sách trắng; không có SQL thô chứa dữ liệu người dùng | `AccessControlTest::test_hostile_search…` |
| XSS | Blade escape mặc định; `{!! !!}` chỉ dùng cho JSON-LD (đã `JSON_HEX_TAG`) và thẻ `<img>` đã `e()`; CSP chặn script không có nonce; link banner chỉ nhận `/…` hoặc `http(s)://` | `SecurityHeadersTest`, `BannerTest`, `SettingsTest` |
| CSRF | Token CSRF cho mọi form; cookie phiên `SameSite=Lax`; webhook cổng thanh toán là route không phiên, xác thực bằng chữ ký | Mặc định Laravel + `VnpayTest`, `MomoTest`, `StripeTest` |
| Tải tệp lên | Đọc nội dung thật (không tin tên/đuôi/MIME), giải mã và mã hoá lại bằng GD (xoá EXIF và dữ liệu đính kèm), tên ngẫu nhiên, giới hạn dung lượng, số lượng và **số điểm ảnh** (chống "ảnh bom") | `ImageUploadTest`, `AccessControlTest` |
| Thanh toán / đơn hàng | Giá tính lại hoàn toàn ở server; khoá hàng khi tồn kho; webhook kiểm chữ ký và idempotent; hoàn tiền chỉ qua `OrderService` | `CheckoutTest`, `OrderServiceTest`, `VnpayTest` |
| Cấu hình | `APP_DEBUG=false` ở production, cookie `Secure`, HSTS, header bảo mật, khoá bí mật chỉ trong `.env` | Mục 3 và `DEPLOYMENT.md` |
| Thành phần có lỗ hổng | `composer audit` và `npm audit` sạch (02/10/2026) | Chạy lại trước mỗi lần phát hành |
| Ghi log & giám sát | Audit log cho thao tác nhạy cảm (đổi vai trò, mật khẩu, đơn hàng, cài đặt), không lưu mật khẩu | `RoleAndAuditTest` |
| Giới hạn tần suất | Mỗi chức năng một bộ đếm riêng: giỏ hàng, mã giảm giá, thanh toán, huỷ đơn, đánh giá, đăng ký, quên mật khẩu, xác minh email, webhook, OAuth | `CartTest`, `CouponTest`, `CheckoutTest`, `AuthenticationTest` |

## 2. Header HTTP

Middleware `App\Http\Middleware\SecurityHeaders` (nhóm `web`) gửi:

- `Content-Security-Policy` — `default-src 'self'`; `script-src 'self' 'nonce-…'` (nonce đổi theo từng request; Vite tự gắn nonce); `style-src 'self' 'unsafe-inline'`; `img-src 'self' data: blob: https:` + origin của `APP_URL`; `object-src 'none'`; `base-uri 'self'`; `frame-ancestors 'none'`.
- `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`.
- `Permissions-Policy`: tắt camera, micro, định vị, payment API, USB.
- `Strict-Transport-Security` — chỉ gửi qua HTTPS ở production.

Cấu hình trong `config/security.php`:

| Biến `.env` | Ý nghĩa |
|---|---|
| `SECURITY_CSP=false` | Tắt CSP (không khuyến nghị) |
| `SECURITY_CSP_REPORT_ONLY=true` | Chỉ báo vi phạm trong console, không chặn — dùng khi thử trang mới |
| `SECURITY_CSP_IMG_SOURCES` | Thêm origin CDN phục vụ ảnh, cách nhau bằng dấu phẩy |
| `SECURITY_HSTS=false` | Không gửi HSTS |

Quy tắc khi viết giao diện:

- **Không** viết `onclick=`/`onchange=` hoặc `<script>` inline; đặt hành vi vào `resources/js/app.js` (dùng `data-*`). Test `test_no_page_template_contains_inline_event_handlers…` sẽ báo lỗi nếu vi phạm.
- Nếu bắt buộc có script inline: `<script nonce="{{ Vite::cspNonce() }}">`.
- `style-src` vẫn cho phép style inline vì Bootstrap và biểu đồ đặt style khi chạy; rủi ro thấp hơn nhiều so với script inline. Có thể siết thêm bằng cách chuyển các `style="…"` còn lại ra SCSS.
- Cổng thanh toán: checkout gửi form về site rồi chuyển hướng sang cổng. Vì vậy **không** đặt `form-action` (Chromium áp dụng cả với chuyển hướng).

## 3. Phiên và cookie

- Cookie phiên: `HttpOnly`, `SameSite=Lax`; `Secure` mặc định bật khi `APP_ENV=production` (`SESSION_SECURE_COOKIE`).
- Sau reverse proxy / load balancer đặt `TRUSTED_PROXIES` (`*` hoặc danh sách IP) để nhận đúng HTTPS và IP khách (giới hạn tần suất, audit log).

## 4. Giới hạn đã biết

1. Đăng ký báo "email đã được sử dụng" nên có thể dò xem một email đã có tài khoản hay chưa. Giảm thiểu bằng giới hạn 6 lần/phút/IP; muốn loại bỏ hoàn toàn phải đổi sang luồng "gửi email xác nhận cho cả hai trường hợp".
2. Chưa có xác thực hai lớp (2FA) cho tài khoản quản trị. Nên thêm trước khi mở rộng quy mô.
3. Chưa có hết hạn phiên riêng cho admin (dùng chung `SESSION_LIFETIME`, mặc định 120 phút không hoạt động).
4. `style-src 'unsafe-inline'` (xem mục 2).
5. Hoàn tiền tự động qua cổng thanh toán và thử sandbox thật chưa thực hiện (tạm bỏ qua), nên luồng này chưa được kiểm chứng ngoài môi trường test.
6. Facebook đang tắt (`FACEBOOK_LOGIN_ENABLED=false`).

## 5. Quy trình khi phát hiện lỗ hổng

1. Không công khai; gửi mô tả và cách tái hiện cho người phụ trách dự án.
2. Viết test tái hiện trước, sửa, rồi chạy `composer check` (lint + phân tích tĩnh + test).
3. Nếu lộ khoá bí mật: thu hồi và tạo lại ở nhà cung cấp (Google, Facebook, cổng thanh toán), đổi `APP_KEY` chỉ khi hiểu rõ hậu quả (đăng xuất mọi người, mất dữ liệu mã hoá).

## 6. Danh sách kiểm tra trước mỗi lần phát hành

- [ ] `composer audit` và `npm audit` không còn lỗ hổng mức cao
- [ ] `composer check` xanh
- [ ] `.env` production: `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, HTTPS bật
- [ ] Không có tài khoản demo (`*@example.com`) trên production
- [ ] Mở vài trang chính với `SECURITY_CSP_REPORT_ONLY=true` và kiểm tra console không có vi phạm mới

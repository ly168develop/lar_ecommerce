# Giao diện HTTP ra bên ngoài (API)

Dự án render phía máy chủ nên **không có REST/JSON API** cho ứng dụng di động hay bên thứ ba. Tài liệu này mô tả những điểm vào HTTP mà hệ thống bên ngoài (cổng thanh toán, nhà cung cấp OAuth, công cụ tìm kiếm) gọi vào, kèm quy ước chung. Bảng route đầy đủ: `php artisan route:list`.

## 1. Quy ước chung

- Gốc URL là `APP_URL`. Mọi điểm vào bên dưới dùng HTTPS ở production.
- Trang web dùng session + CSRF. **Các điểm vào máy-gọi-máy** (webhook) nằm ngoài nhóm `web`: không session, không CSRF, xác thực chỉ bằng chữ ký.
- Lỗi: `400` chữ ký/dữ liệu sai, `404` tham chiếu không tồn tại hoặc nhà cung cấp chưa bật, `429` vượt giới hạn tần suất.
- Yêu cầu có header `Accept: application/json` nhận lỗi dạng JSON (`shouldRenderJsonWhen`).
- Mọi phản hồi trang HTML mang header bảo mật (xem `SECURITY.md`).

## 2. Webhook và callback thanh toán

Chi tiết nghiệp vụ và chữ ký từng cổng: `PAYMENT.md`.

| Phương thức | Đường dẫn | Ai gọi | Xác thực | Ghi chú |
|---|---|---|---|---|
| `GET`, `POST` | `/webhooks/payments/{driver}` | Cổng thanh toán (IPN/webhook) | Chữ ký theo từng cổng | `driver` ∈ `vnpay`, `momo`, `stripe`. VNPay gọi bằng **GET**, MoMo và Stripe bằng **POST**. Idempotent: cùng sự kiện gửi lại không xử lý lần hai |
| `GET` | `/payments/{driver}/return` | Trình duyệt của khách (được cổng chuyển hướng về) | Chữ ký trên query | Không cần đăng nhập; xác nhận kết quả rồi chuyển tới trang đơn (cần đăng nhập) |

Giới hạn tần suất: `webhooks` và `payment-return` (bộ đếm riêng, theo IP).

Phản hồi webhook:

| Tình huống | Mã |
|---|---|
| Hợp lệ, đã xử lý (hoặc đã xử lý trước đó) | `200` — VNPay: JSON `{"RspCode":"00","Message":"Confirm Success"}`; Stripe: `{"received":true}`; MoMo: `204` không nội dung |
| Sai chữ ký / thiếu trường | `400` |
| Không tìm thấy giao dịch tham chiếu | `404` |
| Cổng chưa cấu hình / không tồn tại | `404` |

### Đăng ký URL tại cổng

| Cổng | IPN / Webhook | Return URL |
|---|---|---|
| VNPay | `GET {APP_URL}/webhooks/payments/vnpay` | `{APP_URL}/payments/vnpay/return` |
| MoMo | `POST {APP_URL}/webhooks/payments/momo` | `{APP_URL}/payments/momo/return` |
| Stripe | `POST {APP_URL}/webhooks/payments/stripe` (sự kiện `checkout.session.completed`, `…expired`, `…async_payment_*`) | `{APP_URL}/payments/stripe/return` |

## 3. Đăng nhập bằng mạng xã hội (OAuth)

| Phương thức | Đường dẫn | Mô tả |
|---|---|---|
| `GET` | `/auth/{provider}/redirect` | Chuyển người dùng sang nhà cung cấp. `provider` ∈ `google`, `facebook`; `404` nếu chưa cấu hình hoặc đang tắt |
| `GET` | `/auth/{provider}/callback` | Nhà cung cấp gọi về. Tạo hoặc liên kết tài khoản rồi đăng nhập; lỗi thì về `/login` kèm thông báo |

Đăng ký **Authorized redirect URI** chính xác là `{APP_URL}/auth/google/callback` (và `…/facebook/callback` khi bật Facebook). Quy tắc liên kết tài khoản và giới hạn: `SECURITY.md`. Giới hạn tần suất: `social-login` (20 lần/phút/IP).

## 4. SEO

| Phương thức | Đường dẫn | Nội dung |
|---|---|---|
| `GET` | `/robots.txt` | Sinh động. **Production**: chặn `/admin`, `/cart`, `/checkout`, `/account`, `/orders`, `/wishlist`, `/notifications`, các trang đăng nhập/đăng ký/đặt lại mật khẩu, `/payments`, `/webhooks` và trỏ tới sitemap. **Môi trường khác**: `Disallow: /` (không bao giờ bị lập chỉ mục) |
| `GET` | `/sitemap.xml` | Trang chủ, danh mục, sản phẩm đang bán (tối đa 50.000 URL; cache theo phiên bản catalog, 1 giờ) |

## 5. Giới hạn tần suất (rate limit)

Mỗi chức năng một bộ đếm riêng để hoạt động ở chức năng này không khoá chức năng khác. Vượt giới hạn trả `429`.

| Tên | Áp dụng cho | Khoá đếm |
|---|---|---|
| (đăng nhập) | `POST /login` — 5 lần thất bại/phút | email + IP |
| `register` | `POST /register` | IP |
| `password-link` | `POST /forgot-password` | IP |
| `verification` | gửi lại / xác minh email | người dùng |
| `cart`, `coupon` | thêm vào giỏ, áp mã giảm giá | phiên / người dùng |
| `checkout`, `order-pay`, `order-cancel` | đặt hàng, thanh toán lại, huỷ đơn | người dùng |
| `review` | viết / sửa / xoá đánh giá | người dùng |
| `webhooks`, `payment-return` | điểm vào cổng thanh toán | IP |
| `social-login` | OAuth | IP |

Giá trị cụ thể: `AppServiceProvider::configureRateLimiting()`.

## 6. Tác vụ định kỳ (không phải HTTP, nhưng bắt buộc khi triển khai)

| Lệnh | Lịch | Việc |
|---|---|---|
| `orders:cancel-expired` | hằng giờ | Huỷ đơn chưa thanh toán quá hạn (online: `SHOP_ONLINE_PAYMENT_TTL_MINUTES`, mặc định 120 phút; chuyển khoản: `SHOP_BANK_TRANSFER_TTL_HOURS`, mặc định 72 giờ; COD không hết hạn), trả kho, hoàn mã giảm giá |
| `carts:prune` | hằng ngày | Xoá giỏ hàng khách vãng lai không hoạt động quá `shop.cart.guest_cart_days` |

Cần cron: `* * * * * php /đường/dẫn/artisan schedule:run`.

## 7. Nếu sau này cần REST API

Khung đã sẵn: `bootstrap/app.php` trả JSON cho `api/*`; `Policy`, `Action` và `Service` không phụ thuộc HTTP nên dùng lại được. Cần bổ sung: `routes/api.php` (Sanctum), `FormRequest` trả JSON, tài nguyên (`JsonResource`) và tài liệu OpenAPI. Chưa làm vì ngoài phạm vi yêu cầu hiện tại.

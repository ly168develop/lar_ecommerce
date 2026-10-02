# CHANGELOG

## Unreleased

### Phase 15 — Tài liệu cuối
- `README.md` mới; `docs/API.md` (webhook, callback, rate limit, tác vụ định kỳ); `TESTING.md`, `UI_UX.md`, `DEPLOYMENT.md`, `SECURITY.md`; làm mới `DATABASE.md`, `DATABASE_ERD.md`, `TODO.md`.
- `DEPLOYMENT.md` nêu rõ cron `schedule:run` là bắt buộc (huỷ đơn quá hạn, dọn giỏ hàng).

### Phase 14 — Security
- `SecurityHeaders` middleware: CSP có nonce, `X-Frame-Options`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, HSTS (production + HTTPS); cấu hình ở `config/security.php`.
- Chuyển JS inline vào `app.js`; test quét template để không còn `on*=` và `<script>` không nonce.
- Cookie phiên `Secure` mặc định ở production; `TRUSTED_PROXIES`.
- **Sửa lỗ hổng leo thang đặc quyền**: chỉ gán được vai trò có quyền ⊆ quyền của người gán (`UserSafeguards::assertCanAssign`).
- Giới hạn số điểm ảnh khi tải lên (chống "ảnh bom"); `composer audit` và `npm audit` sạch.
- 16 test bảo mật mới (`tests/Feature/Security`).

### Phase 13 — UI/UX
- Thiết kế lại header, footer, trang chủ, đăng nhập/đăng ký theo mockup StyleShop (navy, DM Sans); menu danh mục mở khi hover; menu mobile; header dính.
- Banner trang chủ chỉnh được: dòng nhỏ, tiêu đề, mô tả, nút, chữ viết tay, 3 bố cục, vị trí chữ.
- Khung ảnh sản phẩm vuông cố định, hiệu ứng zoom; icon "chưa có ảnh" ở giữa.
- Rà soát truy cập/responsive: tương phản AA (`$danger` `#d32f2f`), vùng bấm ≥ 24px, cấp tiêu đề, `<h1>` cho admin, bảng admin cuộn trong khung, toast không tràn màn hình nhỏ.
- Đăng nhập Google (Socialite) với quy tắc liên kết an toàn; Facebook đã làm nhưng tắt (`FACEBOOK_LOGIN_ENABLED`).

### Phase 12 — Testing
- Chạy tay trên trình duyệt: đăng ký, đăng nhập, duyệt/tìm kiếm, giỏ hàng, checkout (kèm lỗi), admin tạo sản phẩm, đổi trạng thái đơn đến "Đã giao", thông báo và audit log — ghi trong `TESTING.md`.
- Sửa các lỗi chỉ lộ khi chạy thật: cache model Eloquent (menu, trang chủ), lazy loading ở giỏ hàng nhiều dòng, `@context` bị Blade coi là directive; thông báo lỗi địa chỉ checkout rõ ràng hơn.
- Dữ liệu mẫu cố định (`fake()->seed`) để test seeder không dao động.

### Phase 11 — SEO & performance
- Giảm truy vấn: trang chủ 52 → 18, danh sách sản phẩm 22 → 10 (`SettingsService` một thể hiện mỗi request, `CatalogCache` ghi nhớ trong request, thẻ nhỏ không nạp danh mục/thương hiệu).
- Trang chủ luôn có đúng một `<h1>`.
- Index bổ sung: `orders(status, placed_at)`, `carts(updated_at)`; rà soát `EXPLAIN`.

### Phase 10 — Reporting
- Báo cáo doanh thu, sản phẩm, khách hàng, tồn kho + xuất CSV (chống formula injection), khoảng ngày an toàn, gom theo tháng khi kỳ dài.
- Dashboard có biểu đồ (Chart.js nạp lười): doanh thu 30 ngày, đơn theo trạng thái, top sản phẩm, doanh thu theo danh mục.
- Index `orders(placed_at)`, `users(created_at)`.

### Phase 9 — Reviews
- Đánh giá chỉ cho khách đã nhận hàng (verified purchase), một đánh giá/sản phẩm; sửa/xoá đánh giá của mình.
- Kiểm duyệt admin (duyệt/từ chối/xoá, hàng đợi, lọc) + audit; điểm trung bình tính lại theo đánh giá đã duyệt; sao trên thẻ sản phẩm, tổng quan + phân bố trên trang chi tiết, JSON-LD aggregateRating.

### Phase 8 — Order Management
- Admin: danh sách đơn (lọc, tab cần hoàn tiền), chi tiết, đổi trạng thái theo state machine, xác nhận thu tiền, ghi nhận hoàn tiền; mỗi hành động có permission riêng.
- `OrderService`: hoàn kho/coupon khi huỷ, COD tự thu khi giao, hoàn kho + ghi hoàn tiền khi hoàn đơn, history + audit + thông báo; khoá thống nhất với thanh toán.
- Khách huỷ đơn chưa thanh toán; `orders:cancel-expired` (hằng giờ) huỷ đơn online/chuyển khoản quá hạn.
- Thông báo trong ứng dụng (chuông) + email khi đơn đổi trạng thái.
- **Sửa lỗi**: `throttle:N,1` không đặt tên dùng chung một bộ đếm mỗi người dùng nên thêm giỏ nhiều lần có thể chặn checkout (429). Chuyển sang named rate limiters.

### Phase 7 — Payment
- Lớp `PaymentGateway`/`PaymentManager`/`PaymentService`; driver COD, chuyển khoản (có hướng dẫn trên trang đơn), VNPay, MoMo, Stripe (chỉ bật khi đủ credential).
- Webhook `/webhooks/payments/{driver}` stateless, xác thực chữ ký, idempotent, kiểm tra số tiền; return URL có chữ ký; thanh toán lại đơn online.
- Checkout chỉ cho chọn phương thức đã cấu hình; `config/payment.php` + biến môi trường trong `.env.example`.

### Phase 6 — Cart & Checkout
- Giỏ hàng cho khách và thành viên (gộp khi đăng nhập/đăng ký), tính giá/giảm giá/ship/VAT hoàn toàn ở server (`PriceCalculator`), cảnh báo giá đổi/hết hàng/không còn bán.
- Mã giảm giá (kiểm tra hiệu lực, giới hạn, tối thiểu) + admin CRUD `/admin/coupons`.
- Checkout trong một transaction: khoá tồn kho, snapshot đơn hàng, coupon usage, payment COD, lịch sử trạng thái, email xác nhận; yêu cầu email đã xác minh.
- Đơn hàng phía khách (`/orders`), lệnh `carts:prune`.

### Phase 5 — Client Store
- Trang chủ, danh sách sản phẩm (tìm kiếm, lọc thương hiệu/giá/còn hàng, sắp xếp, phân trang), danh mục (gồm con), chi tiết sản phẩm (gallery, biến thể, tồn kho, liên quan), wishlist.
- Quy tắc hiển thị: chỉ sản phẩm active trong danh mục active.
- SEO: title/description, canonical, Open Graph, JSON-LD Product, noindex cho trang lọc/tìm kiếm.
- Component `x-shop.*`, `x-seo`; view composer cho menu danh mục và badge yêu thích.

### Phase 4 — Product Management
- Danh mục dạng cây (tối đa 3 cấp, chống vòng lặp), thương hiệu, sản phẩm: CRUD admin theo permission, xoá mềm + khôi phục, audit log.
- Ảnh: pipeline upload an toàn (dò loại thật, mã hoá lại bằng GD, tên ngẫu nhiên, thumbnail, disk cấu hình được), ảnh đại diện.
- Biến thể (thuộc tính JSON, giá riêng, tồn kho riêng), `Product::currentPrice()`.
- `InventoryService` (receive, adjustTo, sell, restock) + sổ cái; trang tồn kho admin, lọc sắp hết hàng.
- Factories và `CatalogSeeder` (28 sản phẩm mẫu); component `x-ui.file`, input hỗ trợ tên dạng mảng.

### Phase 3 — Admin Foundation
- Layout admin: sidebar theo permission (cấu hình ở `config/admin.php`), offcanvas trên mobile, breadcrumb, toast flash, dialog xác nhận dùng chung.
- Design system bổ sung: card, badge, table, breadcrumb, empty-state, select, textarea, radio, modal, confirm-modal, dropdown, toast-container, tabs, skeleton, loading, stat. Bootstrap Icons, phân trang Bootstrap 5.
- Dashboard: doanh thu, đơn hàng, khách hàng, sản phẩm, tồn kho thấp, đơn/khách/đánh giá gần đây (kèm empty state).
- Quản lý người dùng (tìm kiếm, lọc, tạo, sửa, khoá/mở khoá, xoá mềm) với các rào chắn: không tự khoá/xoá/đổi vai trò của mình, không hạ/xoá admin cuối cùng, manager chỉ khoá được khách hàng; khoá/xoá thu hồi session.
- Quản lý vai trò & quyền (admin role bị khoá không sửa được).
- `AuditLogger` + trang Nhật ký hoạt động; ghi create/update/role_change/status_change/delete/password_change/permission_change, không lưu mật khẩu.
- Enum `label()`/`color()`, `Money::format()`, `AuthorizesRequests` cho controller.

### Phase 2 — Authentication & Authorization
- Register/login/logout, forgot/reset password, email verification (Blade + Bootstrap, tiếng Việt `lang/vi`).
- `Gate::before` từ permission slugs, middleware `staff`/`active`, `OrderPolicy`, `AddressPolicy`.
- Design system khởi đầu: `x-ui.input|button|alert|checkbox|flash`; layouts base/auth/client/admin; font DM Sans + Fraunces.
- Locale `vi`, timezone Asia/Ho_Chi_Minh, Bootstrap tuỳ biến bằng biến Sass.

### Phase 1 — Architecture & Database
- Migrations cho toàn bộ schema (29 bảng dự kiến + bảng mặc định Laravel), models, enums.
- RBAC: roles, permissions, seeder; tài khoản dev.
- Tests: schema, seeder/RBAC, OrderStatus transitions (MySQL test DB).

### Phase 0 — Setup & Discovery
- Laravel 13, MySQL, Vite, Bootstrap 5.3 (thay Tailwind), docs đề xuất.

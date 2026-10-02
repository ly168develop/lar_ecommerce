# Kiểm thử (Testing)

Cập nhật: 02/10/2026 (Phase 12). Tình trạng: **443 test tự động xanh**, Larastan level 5 sạch, Pint sạch; các luồng người dùng chính đã chạy tay trên trình duyệt (mục 4).

## 1. Chạy kiểm thử

```bash
composer check            # = pint --test + phpstan analyse + php artisan test
php artisan test          # chỉ test
php artisan test --filter=CheckoutTest
composer lint             # style (Laravel Pint, chỉ kiểm tra)
composer analyse          # Larastan level 5
```

- Test chạy trên **MySQL thật** (`laravel_ecommerce_test`), không dùng SQLite, để hành vi khoá hàng, JSON, collation giống production. Cấu hình ở `phpunit.xml` (`DB_DATABASE`, `CACHE_STORE=array`, `QUEUE_CONNECTION=sync`, `MAIL_MAILER=array`).
- Mỗi test dùng `RefreshDatabase`; dữ liệu nền (vai trò, quyền, tài khoản mẫu) nạp bằng `RolePermissionSeeder`, `UserSeeder`.
- `withoutVite()` được bật để test không cần build asset.
- Dữ liệu mẫu (`DatabaseSeeder`) được cố định bằng `fake()->seed(...)` nên các test dựa trên seeder không còn dao động.

## 2. Phân bố test tự động

| Nhóm | Số test | Nội dung chính |
|---|---|---|
| `Auth` | 46 | Đăng ký, đăng nhập, giới hạn tần suất, quên/đặt lại mật khẩu, xác minh email, đăng nhập Google/Facebook |
| `Admin` | 35 | Phân quyền theo vai trò, quản lý người dùng, vai trò, audit log, dashboard, cài đặt |
| `Catalog` | 86 | Sản phẩm, biến thể, ảnh, danh mục, thương hiệu, tồn kho, banner |
| `Shop` | 55 | Giỏ hàng, mã giảm giá, checkout, tính giá |
| `Orders` | 32 | Máy trạng thái đơn, hành động của khách, quản trị đơn, hoàn tiền |
| `Payment` | 41 | COD, chuyển khoản, VNPay, MoMo, Stripe (chữ ký, idempotent, webhook) |
| `Reviews` | 22 | Mua hàng đã xác thực, kiểm duyệt, điểm trung bình |
| `Reports` | 17 | Định nghĩa doanh thu, xuất CSV, chống formula injection |
| `Store` | 64 | Trang chủ/danh mục/tìm kiếm, SEO, hiệu năng (đếm truy vấn), yêu thích, cache |
| `Security` | 16 | Header + CSP, leo thang đặc quyền, tải tệp độc hại, ảnh bom, cookie, XSS, đầu vào độc hại |
| `Unit` | 11 | Tiền tệ, giá, quy đổi |

Các nhóm bất biến được kiểm chứng bằng test (không chỉ bằng đọc code):

- Tồn kho chỉ được ghi qua `InventoryService`; sổ kho append-only; không bán quá số tồn.
- Giá luôn tính lại ở server; tổng tiền khách thấy lúc đặt phải khớp (`expected_total`).
- Chuyển trạng thái đơn chỉ theo đường hợp lệ; huỷ đơn hoàn kho và mã giảm giá.
- Webhook thanh toán idempotent (cùng khoá giao dịch xử lý một lần).
- Số truy vấn của trang chủ/danh sách/chi tiết sản phẩm không tăng theo số sản phẩm (chặn N+1).
- Không template nào chứa JS inline (sẽ bị CSP chặn).

## 3. Phân tích tĩnh và định dạng

- **Larastan level 5** (`phpstan.neon`, `parseModelCastsMethod: true`): 0 lỗi.
- **Laravel Pint** (preset Laravel): 0 lỗi.
- `Model::preventLazyLoading` bật ngoài production: truy vấn N+1 gây lỗi ngay khi chạy test hoặc dev.

## 4. Luồng chạy tay trên trình duyệt (02/10/2026)

Chạy trên `php artisan serve` với dữ liệu mẫu, trình duyệt tích hợp của Claude. Mỗi luồng gồm cả trường hợp lỗi.

| # | Luồng | Kết quả |
|---|---|---|
| 1 | **Đăng ký** tài khoản mới → chuyển sang trang yêu cầu xác minh email; truy cập `/checkout` khi chưa xác minh bị chuyển về trang xác minh | Đạt |
| 2 | **Đăng nhập** bằng tài khoản khách và quản trị | Đạt |
| 3 | **Duyệt / tìm kiếm** `/products?q=…&sort=price_asc`, menu danh mục (hover và mobile) | Đạt (đã phát hiện và sửa 3 lỗi, xem mục 5) |
| 4 | **Thêm vào giỏ** 2 sản phẩm đang khuyến mãi → giỏ hàng: 2 × 1.119.200 = 2.238.400 ₫, miễn phí vận chuyển, VAT 203.491 ₫ (10% đã gồm trong giá) | Đạt |
| 5 | **Checkout**: gửi form trống → báo lỗi từng ô; điền đủ → đơn `ORD-…` tạo, COD, "Chờ xác nhận", tổng khớp giỏ; giỏ được dọn; sổ kho ghi giao dịch `sale` (tồn sau = 22) | Đạt |
| 6 | **Admin tạo sản phẩm**: giá khuyến mãi lớn hơn giá gốc bị từ chối kèm giữ lại dữ liệu đã nhập; sửa giá và lưu → sản phẩm hiện trên cửa hàng với giá gạch, còn hàng | Đạt |
| 7 | **Admin đổi trạng thái đơn**: chỉ hiện các trạng thái kế tiếp hợp lệ; đi hết `Chờ xác nhận → Đã xác nhận → Đang xử lý → Đang giao → Đã giao`; COD tự chuyển "Đã thanh toán" khi giao; lịch sử ghi đúng người thao tác và ghi chú; còn lại thao tác "Đã hoàn tiền" | Đạt |
| 8 | **Thông báo cho khách** sau các bước trên (hàng đợi `database`): sau khi chạy `queue:work`, khách nhận 4 thông báo, không có job lỗi | Đạt |
| 9 | **Audit log** ghi `status_change`, `payment_paid` | Đạt |
| 10 | **Báo cáo, banner, đơn hàng, sản phẩm** trong admin tải không lỗi, không vi phạm CSP | Đạt |

Lưu ý khi chạy tay: thông báo đơn hàng chạy qua hàng đợi, nên khi dev cần bật worker (`composer dev` đã có sẵn, hoặc `php artisan queue:work`); nếu không, khách chưa thấy thông báo.

## 5. Lỗi tìm được bằng chạy tay (đã sửa)

Các lỗi mà test tự động bỏ sót vì môi trường test khác môi trường chạy thật:

1. **Menu danh mục lỗi 500** khi cache là `database`: model Eloquent không thể lấy lại từ cache (`serializable_classes` tắt). Sửa: cache mảng thuần; có test dùng cache `file`.
2. **Trang chủ lỗi 500** sau khi quay lại (cùng nguyên nhân): bỏ cache các collection Eloquent.
3. **Giỏ hàng lỗi 500** (lazy loading `primaryImage`) khi giỏ có từ 2 dòng: nạp trước quan hệ; có test nhiều dòng.
4. **Dữ liệu có-cấu-trúc (JSON-LD) hỏng**: Laravel 13 coi `@context` là directive Blade.
5. **Ảnh không có ảnh** hiển thị lệch (CSS), banner không có chữ, v.v. (lỗi giao diện, xem `UI_UX.md`).

Đã sửa thêm sau khi chạy tay: thông báo lỗi checkout "…không được bỏ trống khi một trong address id không có giá trị" nay là câu tiếng Việt rõ ràng ("Vui lòng nhập địa chỉ…"), có trong `CheckoutRequest::messages()`.

## 6. Chưa thực hiện

- **Dusk / test trình duyệt tự động**: chưa dùng vì cần tải chromedriver; các luồng ở mục 4 chạy tay và được ghi lại ở đây.
- **Thanh toán sandbox thật** (VNPay, MoMo, Stripe) và hoàn tiền tự động qua cổng: tạm bỏ qua theo yêu cầu; driver được test bằng chữ ký và payload giả.
- **Kiểm thử tải**: đã đo thủ công với 20.000 sản phẩm và 60.000 đơn (danh sách ~63 ms, báo cáo 30 ngày nhanh); chưa có kịch bản tải tự động.

## 7. Quy ước khi thêm test

- Mỗi lỗi sửa xong kèm một test tái hiện (xem `NavCategoriesCacheTest`, `QueryShapeTest`).
- Test phân quyền nên kiểm cả hai phía: người có quyền làm được, người không có quyền nhận 403/redirect.
- Test hiệu năng đếm truy vấn dùng so sánh giữa hai kích thước dữ liệu, sau khi làm nóng cache, không dùng số tuyệt đối dễ vỡ.
- Không dùng `sleep` hay phụ thuộc thời gian thực; dùng `Carbon::setTestNow`.

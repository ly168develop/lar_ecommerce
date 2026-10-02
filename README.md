# StyleShop — Laravel E-commerce

Website bán hàng đầy đủ (khu khách hàng + khu quản trị) xây dựng bằng **Laravel 13**, **MySQL**, **Blade** và **Bootstrap 5.3**, render phía máy chủ. Giao diện theo mockup StyleShop, ngôn ngữ mặc định tiếng Việt, tiền tệ VND.

## Tính năng

**Khách hàng**
- Trang chủ (banner quản lý được, sản phẩm SALE / nổi bật / bán chạy, danh mục, đánh giá), tìm kiếm không phân biệt dấu, lọc và sắp xếp
- Chi tiết sản phẩm: ảnh, biến thể, tồn kho, đánh giá của người đã mua, sản phẩm liên quan, dữ liệu có cấu trúc (JSON-LD)
- Giỏ hàng (khách vãng lai và thành viên, tự gộp khi đăng nhập), mã giảm giá, danh sách yêu thích
- Thanh toán: COD, chuyển khoản, VNPay, MoMo, Stripe; tổng tiền luôn được tính lại ở server
- Tài khoản: sổ địa chỉ, đơn hàng (theo dõi, huỷ), thông báo, đăng ký / đăng nhập (kèm Google), xác minh email, quên mật khẩu

**Quản trị**
- Phân quyền theo vai trò (RBAC) với quyền chi tiết, nhật ký hoạt động (audit log)
- Sản phẩm, biến thể, ảnh, danh mục, thương hiệu, tồn kho (sổ kho chỉ ghi thêm), mã giảm giá, banner trang chủ (nhiều bố cục), đánh giá (kiểm duyệt), cài đặt cửa hàng
- Đơn hàng với máy trạng thái, hoàn kho, xác nhận thanh toán, hoàn tiền
- Báo cáo doanh thu, sản phẩm bán chạy, danh mục, khách hàng, tồn kho; xuất CSV

**Nền tảng**: SEO (sitemap, robots, canonical, JSON-LD), cache có phiên bản, chống N+1, header bảo mật + CSP, giới hạn tần suất riêng cho từng chức năng.

## Công nghệ

| | |
|---|---|
| Backend | PHP 8.3, Laravel 13, MySQL 8 (đã chạy thử 8.4) |
| Frontend | Blade, Bootstrap 5.3 (Sass), Bootstrap Icons, Vite, Chart.js (chỉ nạp ở trang báo cáo) |
| Kiểm thử | PHPUnit (MySQL thật), Larastan level 5, Laravel Pint |
| Đăng nhập xã hội | Laravel Socialite (Google; Facebook đã làm nhưng đang tắt) |

## Bắt đầu nhanh

Yêu cầu: PHP ≥ 8.3 (curl, fileinfo, gd, intl, mbstring, openssl, pdo_mysql, zip), Composer 2, Node 20+, MySQL 8.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Tạo hai cơ sở dữ liệu `laravel_ecommerce` và `laravel_ecommerce_test` (utf8mb4), chỉnh `DB_*` trong `.env`, rồi:

```bash
php artisan migrate --seed
php artisan storage:link
composer dev          # máy chủ web + hàng đợi + Vite
```

Mở <http://localhost:8000>. Chỉ cần xem giao diện thì `npm run build` và `php artisan serve` là đủ.

> Thông báo đơn hàng chạy qua hàng đợi: nếu không chạy `composer dev` thì cần `php artisan queue:work`, nếu không khách sẽ không thấy thông báo.

### Tài khoản mẫu (chỉ môi trường phát triển)

`php artisan db:seed` (khi `APP_ENV` khác `production`) tạo dữ liệu mẫu cố định gồm sản phẩm, đơn hàng, đánh giá và 3 tài khoản `admin@example.com`, `manager@example.com`, `client@example.com`. Mật khẩu mẫu nằm trong `database/seeders/UserSeeder.php`; **không bao giờ** dùng các tài khoản này trên production (seeder không chạy ở production).

## Lệnh thường dùng

| Lệnh | Việc |
|---|---|
| `composer dev` | Chạy web, queue, Vite cùng lúc |
| `composer check` | Pint + Larastan + toàn bộ test (chạy trước mỗi commit) |
| `php artisan test --filter=Checkout` | Chạy một nhóm test |
| `npm run build` | Build asset cho production |
| `php artisan orders:cancel-expired` | Huỷ đơn chưa thanh toán quá hạn, trả kho (chạy hằng giờ bởi scheduler) |
| `php artisan carts:prune` | Xoá giỏ hàng khách vãng lai quá hạn (chạy hằng ngày) |

## Kiến trúc tóm tắt

Controller mỏng → `FormRequest` (kiểm tra + phân quyền) → `Action` (một nghiệp vụ, trong một transaction) → `Service`/`Repository`. Quy tắc quan trọng:

- Tồn kho chỉ được thay đổi qua `InventoryService`; sổ kho chỉ ghi thêm.
- Trạng thái đơn chỉ đổi qua `OrderService::transition()`.
- Giá, giảm giá, phí ship, thuế luôn tính lại ở server (`PriceCalculator`); tiền lưu dạng số nguyên VND, giá đã gồm VAT 10%.
- Quyền là các `Gate` (slug quyền = tên ability); admin qua `Gate::before`.

```
app/
  Actions/        nghiệp vụ theo từng use case (Admin/, Auth/, Client/)
  Http/           Controllers (Admin/, Auth/, Client/), Requests, Middleware
  Models/ Enums/  Eloquent và enum có label()/color()
  Policies/       dữ liệu của chính người dùng
  Repositories/ Services/   truy vấn đọc, logic lõi (kho, đơn, thanh toán, báo cáo)
resources/views/  layouts/, client/, admin/, auth/, components/{ui,shop}
resources/scss/   _variables, _base, _shop, _home, _auth, _admin
tests/            Feature/ (theo module), Unit/
docs/             tài liệu chi tiết
```

## Tài liệu

| Chủ đề | File |
|---|---|
| Kiến trúc, quyết định thiết kế | `docs/ARCHITECTURE.md`, `docs/PROJECT_ANALYSIS.md` |
| Cơ sở dữ liệu | `docs/DATABASE.md`, `docs/DATABASE_ERD.md` |
| Phân quyền | `docs/AUTHORIZATION.md` |
| Danh mục / cửa hàng / thanh toán đơn | `docs/CATALOG.md`, `docs/STOREFRONT.md`, `docs/CHECKOUT.md` |
| Tồn kho, đơn hàng, thanh toán | `docs/INVENTORY.md`, `docs/ORDER_FLOW.md`, `docs/PAYMENT.md` |
| Đánh giá, báo cáo | `docs/REVIEWS.md`, `docs/REPORTS.md` |
| Giao diện HTTP bên ngoài (webhook, callback) | `docs/API.md` |
| SEO, hiệu năng | `docs/SEO.md` |
| Giao diện và truy cập | `docs/UI_UX.md` |
| Kiểm thử | `docs/TESTING.md` |
| Bảo mật | `docs/SECURITY.md` |
| Triển khai | `docs/DEPLOYMENT.md` |
| Môi trường phát triển | `docs/DEVELOPMENT.md` |
| Lịch sử thay đổi, việc còn lại | `docs/CHANGELOG.md`, `docs/TODO.md` |

## Triển khai

Xem `docs/DEPLOYMENT.md`. Tóm tắt: `APP_ENV=production`, `APP_DEBUG=false`, HTTPS, `php artisan optimize`, một worker queue và **một dòng cron** chạy `php artisan schedule:run` mỗi phút (bắt buộc: huỷ đơn quá hạn và dọn giỏ hàng).

## Việc còn lại

Ảnh thật cho banner, blog thật, đăng ký nhận ưu đãi, hai lớp xác thực (2FA) cho quản trị, thử cổng thanh toán trên sandbox thật. Danh sách đầy đủ: `docs/TODO.md`.

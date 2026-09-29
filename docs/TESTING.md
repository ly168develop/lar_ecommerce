# TESTING (đề xuất chiến lược)

- Runner: PHPUnit 12 qua `php artisan test`. DB test: MySQL riêng `laravel_ecommerce_test` (giống production để test lock/constraint), `RefreshDatabase`. Cấu hình trong `phpunit.xml`.
- Factories cho mọi model chính; seeder riêng cho roles/permissions dùng trong test.

| Loại | Phạm vi |
|---|---|
| Unit | Pricing/discount/coupon, OrderStatus transitions, Money, InventoryService, slug |
| Feature | Auth (register/login/logout/reset), authorization (policy, admin middleware, matrix theo role), cart, checkout (transaction, hết hàng, giá bị đổi, race), order update, CRUD admin, upload validation, webhook signature |
| Browser | Dusk hoặc browser pane thủ công cho flow: Register, Login, Browse, Add cart, Checkout, Place order, Admin login, Create product, Update order (quyết định ở Phase 12) |

- Mỗi phase phải xanh trước khi sang phase sau.
- Static analysis/format: Laravel Pint (đã có); đề xuất thêm Larastan level vừa phải ở Phase 12.
- Test bảo mật: CSRF, mass assignment, truy cập chéo tài khoản (IDOR), rate limit login.

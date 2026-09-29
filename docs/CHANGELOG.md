# CHANGELOG

## Unreleased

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

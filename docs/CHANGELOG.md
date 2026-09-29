# CHANGELOG

## Unreleased
### Phase 2 — Authentication & Authorization
- Register/login/logout, forgot/reset password, email verification (Blade + Bootstrap, tiếng Việt `lang/vi`).
- Gate::before từ permission slugs, middleware `staff`/`active`, OrderPolicy, AddressPolicy.
- Design system khởi đầu: `x-ui.input|button|alert|checkbox|flash`; layouts base/auth/client/admin; font DM Sans + Fraunces.
- Locale `vi`, timezone Asia/Ho_Chi_Minh, Bootstrap tuỳ biến biến Sass.

### Phase 1 � Architecture & Database
- Migrations cho to�n b? schema (29 b?ng d? ki?n + b?ng m?c d?nh Laravel), models, enums.
- RBAC: roles, permissions, seeder; t�i kho?n dev.
- Tests: schema, seeder/RBAC, OrderStatus transitions (MySQL test DB).

### Phase 0 � Setup & Discovery
- Laravel 13, MySQL, Vite, Bootstrap 5.3 (thay Tailwind), docs d? xu?t.

# DEVELOPMENT

## Requirements
PHP >= 8.3 (extensions: curl, fileinfo, gd, intl, mbstring, openssl, pdo_mysql, zip), Composer 2, Node 22+, MySQL 8.x.

## Installation
```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

## .env (MySQL)
Mặc định trong `.env.example`: `DB_HOST=127.0.0.1`, `DB_PORT=3307` (Laragon MySQL 8.4), `DB_DATABASE=laravel_ecommerce`, `DB_USERNAME=root`, `DB_PASSWORD=` (trống — chỉ dev). Tạo 2 database trước:
```sql
CREATE DATABASE laravel_ecommerce CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE laravel_ecommerce_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```
Đổi `DB_PORT` (thường 3306) và mật khẩu theo máy của bạn. Không commit `.env`.

Locale mặc định `vi` (`APP_LOCALE`), múi giờ `Asia/Ho_Chi_Minh` (`APP_TIMEZONE`). Email dev ghi vào `storage/logs` (`MAIL_MAILER=log`) nên link xác minh/đặt lại mật khẩu xem trong log.

## Migrate & seed
```bash
php artisan migrate --seed          # roles, permissions + tài khoản dev (user seeder không chạy ở production)
php artisan migrate:fresh --seed    # reset toàn bộ DB local
```

## Tài khoản development (CHỈ dùng local)
| Email | Role | Mật khẩu |
|---|---|---|
| admin@example.com | admin | `password` |
| manager@example.com | manager | `password` |
| client@example.com | client | `password` |

Không dùng các tài khoản này ở staging/production.

## Chạy local
```bash
php artisan serve      # http://localhost:8000
npm run dev            # Vite (Bootstrap/SCSS/JS)
npm run build          # build production assets
```

## Testing
```bash
php artisan test       # dùng DB laravel_ecommerce_test (MySQL); Vite bị vô hiệu hoá trong test
vendor/bin/pint        # format code
```

## Ngôn ngữ
File dịch tiếng Việt (`lang/vi`) được sinh bằng `laravel-lang/common` (dev dependency) qua `php artisan lang:add vi` và đã commit; không cần package này khi chạy production.

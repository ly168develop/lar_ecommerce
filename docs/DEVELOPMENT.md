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
M?c d?nh trong `.env.example`: `DB_HOST=127.0.0.1`, `DB_PORT=3307` (Laragon MySQL 8.4), `DB_DATABASE=laravel_ecommerce`, `DB_USERNAME=root`, `DB_PASSWORD=` (tr?ng — ch? dev). T?o 2 database tru?c:
```sql
CREATE DATABASE laravel_ecommerce CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE laravel_ecommerce_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```
Ð?i `DB_PORT` (thu?ng 3306) và m?t kh?u theo máy c?a b?n. Không commit `.env`.

## Migrate & seed
```bash
php artisan migrate --seed          # roles, permissions + tài kho?n dev (không ch?y user seeder ? production)
php artisan migrate:fresh --seed    # reset toàn b? DB local
```

## Tài kho?n development (CH? dùng local)
| Email | Role | M?t kh?u |
|---|---|---|
| admin@example.com | admin | `password` |
| manager@example.com | manager | `password` |
| client@example.com | client | `password` |

Không dùng các tài kho?n này ? staging/production.

## Ch?y local
```bash
php artisan serve      # http://localhost:8000
npm run dev            # Vite (Bootstrap/SCSS/JS)
npm run build          # build production assets
```

## Testing
```bash
php artisan test       # dùng DB laravel_ecommerce_test (MySQL)
vendor/bin/pint        # format code
```

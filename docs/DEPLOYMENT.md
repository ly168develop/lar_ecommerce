# Triển khai (Deployment)

Hướng dẫn đưa website lên máy chủ production. Các bước dưới đây giả định Linux (Ubuntu/Debian), Nginx, PHP-FPM, MySQL.

## 1. Yêu cầu

| Thành phần | Phiên bản |
|---|---|
| PHP | 8.3+ với các extension: `bcmath, ctype, curl, dom, fileinfo, gd, intl, mbstring, openssl, pdo_mysql, tokenizer, xml, zip` |
| MySQL | 8.0+ (đã chạy thử trên 8.4), charset `utf8mb4`, collation `utf8mb4_unicode_ci` |
| Composer | 2.x |
| Node.js | 20+ (chỉ để build asset; không cần chạy trên server nếu build ở CI) |
| Web server | Nginx (hoặc Apache) + PHP-FPM, bắt buộc HTTPS |
| Cache / queue | Redis được khuyến nghị; tối thiểu dùng `database` |

## 2. Lấy mã nguồn và cài đặt

```bash
git clone <repo> /var/www/shop && cd /var/www/shop
composer install --no-dev --optimize-autoloader
npm ci && npm run build        # hoặc build ở CI rồi upload public/build
cp .env.example .env && php artisan key:generate
```

Thư mục `storage/` và `bootstrap/cache/` phải ghi được bởi user chạy PHP-FPM:

```bash
chown -R www-data:www-data storage bootstrap/cache
php artisan storage:link
```

## 3. Cấu hình `.env` cho production

```env
APP_ENV=production
APP_DEBUG=false                 # BẮT BUỘC false: debug lộ mã nguồn và biến môi trường
APP_URL=https://tenmiencuaban.com
APP_LOCALE=vi

DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=...
DB_USERNAME=...                 # user riêng, chỉ quyền trên DB này
DB_PASSWORD=...

SESSION_DRIVER=database         # hoặc redis
SESSION_SECURE_COOKIE=true      # cookie chỉ đi qua HTTPS (mặc định true khi APP_ENV=production)
TRUSTED_PROXIES=*               # nếu đứng sau load balancer / reverse proxy (hoặc danh sách IP)
SECURITY_CSP_REPORT_ONLY=false  # đặt true tạm thời để thử mà không chặn (xem docs/SECURITY.md)
CACHE_STORE=redis               # database cũng chạy được nhưng chậm hơn
QUEUE_CONNECTION=redis          # hoặc database

MAIL_MAILER=smtp                # cấu hình SMTP thật (đăng ký, đặt lại mật khẩu, thông báo đơn)
MAIL_HOST=...
MAIL_FROM_ADDRESS=...

LOG_LEVEL=warning
```

Khoá bí mật (thanh toán, đăng nhập mạng xã hội) chỉ nằm trong `.env`, không commit:

```env
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
FACEBOOK_LOGIN_ENABLED=false
VNPAY_*, MOMO_*, STRIPE_*      # chỉ điền cổng nào dùng; để trống thì cổng đó tự ẩn
```

Redirect URI đăng ký tại nhà cung cấp OAuth: `https://tenmiencuaban.com/auth/google/callback` (và `/auth/facebook/callback`).
Webhook cổng thanh toán: `https://tenmiencuaban.com/webhooks/<driver>` (xem `docs/PAYMENT.md`).

## 4. Cơ sở dữ liệu

```bash
php artisan migrate --force
php artisan db:seed --force      # production chỉ seed vai trò/quyền (RolePermissionSeeder)
```

Dữ liệu mẫu (sản phẩm, đơn hàng, tài khoản demo) **chỉ** được seed khi `APP_ENV` khác `production`.

Tạo tài khoản quản trị đầu tiên trên production bằng tinker rồi gán vai trò `admin`, và đổi mật khẩu ngay:

```bash
php artisan tinker
>>> $u = App\Models\User::create(['name' => 'Quản trị', 'email' => '...', 'password' => '...', 'status' => 'active']);
>>> $u->forceFill(['email_verified_at' => now()])->save();
>>> $u->roles()->attach(App\Models\Role::where('slug', 'admin')->first());
```

## 5. Tối ưu hoá (chạy mỗi lần deploy)

```bash
php artisan optimize        # cache config, route, event, view
php artisan icons:cache 2>/dev/null || true
php artisan queue:restart   # worker nạp mã mới
```

Sau khi đổi `.env` phải chạy lại `php artisan config:cache`.

- Bật OPcache (`opcache.enable=1`, `opcache.validate_timestamps=0` ở production, nhớ reload PHP-FPM khi deploy).
- `public/build/assets/*` có tên chứa hash nên cache được vĩnh viễn (xem cấu hình Nginx).

## 6. Nginx

```nginx
server {
    listen 443 ssl http2;
    server_name tenmiencuaban.com;
    root /var/www/shop/public;
    index index.php;

    client_max_body_size 10M;               # ảnh sản phẩm tối đa 2MB x nhiều ảnh

    gzip on;
    gzip_types text/css application/javascript application/json image/svg+xml;

    location /build/ {                      # asset đã băm tên: cache 1 năm
        add_header Cache-Control "public, max-age=31536000, immutable";
        try_files $uri =404;
    }
    location /storage/ {                    # ảnh người dùng tải lên
        add_header Cache-Control "public, max-age=2592000";
        try_files $uri =404;
    }
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    }
    location ~ /\.(?!well-known) { deny all; }
}
server {                                    # chuyển hướng http -> https
    listen 80;
    server_name tenmiencuaban.com;
    return 301 https://$host$request_uri;
}
```

## 7. Queue và scheduler

Email (xác minh, đặt lại mật khẩu, thông báo đơn) chạy qua queue. Dùng Supervisor:

```ini
[program:shop-worker]
command=php /var/www/shop/artisan queue:work --sleep=3 --tries=3 --max-time=3600
user=www-data
autostart=true
autorestart=true
numprocs=1
stopwaitsecs=3600
```

**Scheduler là bắt buộc.** Hệ thống có hai tác vụ định kỳ: `orders:cancel-expired` (hằng giờ: huỷ đơn chưa thanh toán quá hạn và trả kho) và `carts:prune` (hằng ngày: dọn giỏ hàng khách vãng lai). Thiếu cron thì kho bị giữ mãi bởi các đơn không bao giờ thanh toán. Thêm một dòng cron:

```cron
* * * * * www-data php /var/www/shop/artisan schedule:run >> /dev/null 2>&1
```

Thời hạn đơn: `SHOP_ONLINE_PAYMENT_TTL_MINUTES` (mặc định 120), `SHOP_BANK_TRANSFER_TTL_HOURS` (mặc định 72); COD không hết hạn.

## 8. SEO sau khi lên production

- `robots.txt` và `sitemap.xml` được tạo động (`/robots.txt`, `/sitemap.xml`); gửi sitemap lên Google Search Console.
- Kiểm tra `APP_URL` đúng (canonical, sitemap, JSON-LD dùng giá trị này).
- Khi catalog vượt 50.000 URL cần chuyển sitemap sang dạng index (xem `docs/SEO.md`).

## 9. Sao lưu

- Cơ sở dữ liệu: `mysqldump --single-transaction` hằng ngày, giữ tối thiểu 7 bản, thử khôi phục định kỳ.
- Thư mục `storage/app/public` (ảnh sản phẩm, banner).
- Không sao lưu `.env` chung với mã nguồn; lưu ở nơi riêng.

## 10. Danh sách kiểm tra trước khi mở cho khách

- [ ] `APP_DEBUG=false`, `APP_ENV=production`, `SESSION_SECURE_COOKIE=true`
- [ ] HTTPS hoạt động, http tự chuyển sang https
- [ ] Đã chạy `php artisan optimize` và `storage:link`
- [ ] Worker queue đang chạy; gửi thử một email đặt lại mật khẩu
- [ ] Cron `schedule:run` đang chạy (`php artisan schedule:list` hiển thị hai tác vụ)
- [ ] Đổi mật khẩu mọi tài khoản mặc định; xoá tài khoản demo nếu có
- [ ] Cài đặt cửa hàng (tên, liên hệ, phí ship) đã nhập đúng trong trang admin
- [ ] Webhook cổng thanh toán trỏ đúng URL và đã thử giao dịch thật nhỏ
- [ ] Đã gửi `sitemap.xml` cho công cụ tìm kiếm
- [ ] Sao lưu tự động đã chạy ít nhất một lần

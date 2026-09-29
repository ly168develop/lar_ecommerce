# ARCHITECTURE (đề xuất)

## Nguyên tắc
Controller mỏng → validate bằng FormRequest → gọi Action/Service → trả view/redirect. Business logic không nằm trong controller hay Blade. Authorization qua Policies/Gates, không hard-code role trong controller.

## Cấu trúc thư mục

```
app/
├── Actions/            # 1 use case = 1 class, invokable. VD: Cart/AddItemToCart, Checkout/PlaceOrder
├── Enums/              # OrderStatus, PaymentStatus, PaymentMethod, InventoryTransactionType, ProductStatus...
├── Helpers/            # helper thuần (Money, Slug...) — tối thiểu
├── Http/
│   ├── Controllers/
│   │   ├── Client/     # Home, Product, Category, Cart, Checkout, Order, Account, Wishlist, Review
│   │   ├── Admin/      # Dashboard, Product, Category, Brand, Order, User, Inventory, Report...
│   │   └── Auth/
│   ├── Middleware/     # EnsureUserHasRole, EnsureUserIsStaff, SetLocale, ...
│   └── Requests/{Client,Admin,Auth}/
├── Models/
├── Policies/
├── Repositories/       # CHỈ cho query phức tạp: CatalogRepository, ReportRepository
├── Services/           # Logic dùng chung nhiều action: CartService, PricingService, InventoryService,
│   │                   #   OrderService, CouponService, ShippingService, ImageUploadService, AuditLogger
│   └── Payments/       # PaymentGateway interface + drivers (xem PAYMENT.md)
└── Providers/
resources/views/
├── layouts/{client,admin,auth}.blade.php
├── components/         # Blade components (design system)
├── client/  admin/  auth/  emails/
routes/{web.php, client.php, admin.php, auth.php, webhooks.php}
docs/  mockup/
```

## Layering

| Layer | Trách nhiệm |
|---|---|
| Controller | HTTP in/out, gọi authorize, request → action |
| FormRequest | Validation + authorize cơ bản |
| Action | Một use case, bọc `DB::transaction` khi cần |
| Service | Logic tái sử dụng (giá, tồn kho, mã giảm giá) |
| Repository | Truy vấn đọc phức tạp (filter/sort/report) |
| Model | Quan hệ, scopes, casts. `$fillable` tường minh (chống mass assignment) |
| Observer/Event | Audit log, gửi notification, cập nhật cache |

## Routing
- `routes/client.php`: storefront (public) + khu vực `auth` (account, orders, wishlist).
- `routes/admin.php`: prefix `/admin`, middleware `['auth','staff']` + policy/permission `can:` rõ ràng trên từng group.
- `routes/webhooks.php`: `/webhooks/payments/{driver}`, không CSRF, xác thực chữ ký.
- Route model binding theo `slug` cho product/category.

## Quy ước
- `declare(strict_types=1)`, type + return type đầy đủ, PSR-12 (Laravel Pint).
- Tiền: integer (đơn vị nhỏ nhất) + cast/Money helper.
- Enum backed string cho status.
- Soft deletes: products, categories, brands, users, coupons, reviews, banners.
- Upload: disk `public` qua abstraction `Storage` (đổi sang S3 bằng `.env`).
- Cache: config/route/view cache khi deploy; cache catalog ngắn hạn (Phase 11).
- Queue `database` cho email/notification.

## Frontend
Blade + Bootstrap 5.3 (Sass, tuỳ biến biến qua `resources/scss/_variables.scss`) + JS vanilla/ES modules qua Vite. Không SPA. Blade components làm design system (xem UI_UX.md).

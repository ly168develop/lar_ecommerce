# DATABASE (đã implement ở Phase 1 — migrations trong `database/migrations`)

Quy ước chung: engine InnoDB, `utf8mb4_unicode_ci`, PK `id` bigint unsigned, `created_at/updated_at` mọi bảng (trừ pivot thuần), `deleted_at` ở bảng đánh dấu (SD). Tiền = `bigint unsigned` (đơn vị nhỏ nhất; VND = đồng). FK mặc định `restrictOnDelete`, trừ khi ghi khác. `*` = unique.

## 1. Identity & RBAC
| Bảng | Cột chính | Ghi chú |
|---|---|---|
| **users** (SD) | name, email*, email_verified_at, password, phone, avatar, status(active/blocked), last_login_at, remember_token | idx status |
| **roles** | name, slug*, description, is_system | admin, manager, client |
| **permissions** | name, slug*, group | vd `products.create` |
| **role_user** | user_id FK cascade, role_id FK cascade; PK(user_id, role_id) | |
| **permission_role** | permission_id, role_id; PK kép | |
| **social_accounts** | user_id FK cascade, provider(google/facebook), provider_id, email null; unique(provider, provider_id), unique(user_id, provider) | liên kết đăng nhập mạng xã hội |
| **addresses** | user_id FK cascade, label, recipient_name, phone, line1, line2, ward, district, city, province, postal_code, country, is_default | idx(user_id, is_default) |

## 2. Catalog
| Bảng | Cột chính | Ghi chú |
|---|---|---|
| **categories** (SD) | parent_id FK self nullOnDelete, name, slug*, description, image, status, sort_order, seo_title, seo_description | idx(parent_id, sort_order) |
| **brands** (SD) | name, slug*, logo, description, status, seo_* | |
| **products** (SD) | category_id FK, brand_id FK null, name, slug*, sku*, short_description, description, price, sale_price null, cost_price null, sale_starts_at/ends_at null, status(draft/active/archived), is_featured, has_variants, rating_avg, rating_count, seo_title, seo_description | idx(status, is_featured), idx(category_id, status), FULLTEXT(name, short_description) |
| **product_images** | product_id FK cascade, path, alt, sort_order, is_primary | |
| **product_variants** (SD) | product_id FK cascade, sku*, name, options JSON (vd `{"size":"M","color":"Đỏ"}`), price null (null = theo product), sale_price null, image_id null, is_active | |

## 3. Inventory
| Bảng | Cột chính | Ghi chú |
|---|---|---|
| **inventories** | product_id FK, variant_id FK null, quantity, reserved, low_stock_threshold; unique(product_id, variant_id) | 1 dòng = tồn của 1 sellable unit. `available = quantity - reserved` |
| **inventory_transactions** | inventory_id FK, type(purchase/sale/adjustment/return/cancel), quantity_change (±), quantity_after, reference_type/reference_id (morph: order…), note, created_by FK null | append-only; idx(inventory_id, created_at) |

## 4. Cart & Wishlist
| Bảng | Cột chính |
|---|---|
| **carts** | user_id FK null cascade, session_id null, coupon_id null, expires_at; idx session_id |
| **cart_items** | cart_id FK cascade, product_id, variant_id null, quantity, unit_price_snapshot; unique(cart_id, product_id, variant_id) |
| **wishlists** | user_id FK cascade unique |
| **wishlist_items** | wishlist_id FK cascade, product_id FK cascade; unique(wishlist_id, product_id) |

(Giá cart chỉ là snapshot hiển thị; server luôn tính lại khi hiển thị và checkout.)

## 5. Orders & Payments
| Bảng | Cột chính | Ghi chú |
|---|---|---|
| **orders** | code*, user_id FK null, status, payment_status, currency, subtotal, discount_total, shipping_total, tax_total, grand_total, coupon_id null, coupon_code null, shipping_address JSON, billing_address JSON null, customer_name/email/phone, note, placed_at, cancelled_at null | idx(user_id, created_at), idx(status, created_at) |
| **order_items** | order_id FK cascade, product_id null, variant_id null, product_name, sku, options JSON, unit_price, quantity, discount, line_total | snapshot bất biến |
| **order_status_histories** | order_id FK cascade, from_status null, to_status, note, changed_by FK null | idx(order_id, created_at) |
| **payments** | order_id FK, method(cod/bank_transfer/vnpay/momo/stripe), status(pending/paid/failed/refunded/partially_refunded), amount, currency, paid_at null | |
| **payment_transactions** | payment_id FK, type(charge/refund/webhook), provider_ref, amount, status, request JSON, response JSON, idempotency_key* | log gateway, unique idempotency_key |

## 6. Marketing & Content
| Bảng | Cột chính |
|---|---|
| **coupons** (SD) | code*, type(percent/fixed), value, min_order_total, max_discount null, usage_limit null, per_user_limit null, used_count, starts_at, ends_at, is_active |
| **coupon_usages** | coupon_id FK, user_id FK null, order_id FK; unique(coupon_id, order_id) |
| **banners** (SD) | title, eyebrow, subtitle, button_text, accent_text, layout(full/split_right/split_left), text_position(left/center/right), image **null**, link, show_caption, position, sort_order, starts_at/ends_at, is_active | hero trang chủ; `image` được để trống ở bố cục chia đôi |
| **reviews** (SD) | product_id FK, user_id FK, order_item_id FK null, rating tinyint, title, body, status(pending/approved/rejected), is_verified_purchase; unique(user_id, product_id) |

## 7. System
| Bảng | Cột chính |
|---|---|
| **notifications** | chuẩn Laravel (`uuid` id, type, notifiable morph, data, read_at) |
| **settings** | group, key, value JSON, is_public; unique(group, key) |
| **audit_logs** | user_id null, action, entity_type, entity_id, old_values JSON, new_values JSON, ip_address, user_agent, created_at; idx(entity_type, entity_id), idx(user_id, created_at) |

Bảng mặc định Laravel giữ nguyên: `password_reset_tokens`, `sessions`, `cache`, `jobs`, `failed_jobs`.

## 8. Điểm thiết kế quan trọng
- **Race condition**: checkout dùng `DB::transaction` + `lockForUpdate()` trên `inventories` (sắp xếp theo id để tránh deadlock), kiểm tra `available` rồi trừ.
- **Snapshot**: `order_items` lưu tên/SKU/giá tại thời điểm mua; xoá mềm sản phẩm không ảnh hưởng đơn cũ.
- **Idempotency**: webhook/payment dùng `idempotency_key` unique.
- **Rating**: `products.rating_avg/rating_count` denormalize, cập nhật khi review được duyệt.
- **Bổ sung sau nếu cần**: `shipping_methods`/`shipping_zones` (Phase 6), `product_attributes`, `taxes`.

## 9. Ghi chú implement (Phase 1)
- `users`: thêm `phone`, `avatar`, `status`, `last_login_at`, `deleted_at` (sửa trực tiếp migration gốc vì chưa có dữ liệu production).
- `inventories`: `unique(product_id, variant_id)` **không** chặn trùng khi `variant_id` là NULL (hành vi MySQL). `InventoryService` phải `firstOrCreate` trong transaction + `lockForUpdate`; không tạo inventory trực tiếp bằng `create`.
- `products.stock` không có cột riêng; tồn = tổng `inventories.quantity - reserved` (xem INVENTORY.md).
- `rating_avg/rating_count` và `coupons.used_count` không nằm trong `#[Fillable]`; chỉ service cập nhật (chống mass assignment).
- `audit_logs` chỉ có `created_at` (append-only).
- Giá trị mặc định của DB (status...) cũng được khai báo trong `$attributes` của model (User, Order, Product, Payment, Review, Category, Brand) để model vừa tạo có đúng trạng thái mà không cần refresh.
- Enum: `App\Enums\{UserStatus, ActiveStatus, ProductStatus, OrderStatus, PaymentStatus, PaymentMethod, PaymentTransactionType, InventoryTransactionType, CouponType, ReviewStatus}`.
- Seeder: `RolePermissionSeeder` (roles + permissions, idempotent), `UserSeeder` (chỉ non-production).

## 10. Thay đổi sau Phase 1

| Migration | Nội dung |
|---|---|
| `2026_09_30_100001_add_reporting_indexes` | `orders(placed_at)`, `users(created_at)` — báo cáo lọc/nhóm theo ngày |
| `2026_09_30_100002_add_performance_indexes` | `orders(status, placed_at)` (job huỷ đơn quá hạn, bộ lọc đơn chờ), `carts(updated_at)` (dọn giỏ hàng cũ) |
| `2026_10_01_100001_add_show_caption_to_banners` | `banners.show_caption` (chữ đè lên ảnh) |
| `2026_10_01_100002_add_hero_fields_to_banners` | `eyebrow`, `subtitle`, `button_text`, `accent_text`, `layout`, `text_position`; `image` cho phép null |
| `2026_10_02_100001_create_social_accounts_table` | Bảng `social_accounts` |

Số liệu thực tế của DB dev (02/10/2026): 37 bảng, gồm bảng mặc định của Laravel (`cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `sessions`, `password_reset_tokens`, `migrations`) và `notifications`.

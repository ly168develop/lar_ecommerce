# AUTHORIZATION (đề xuất)

## Mô hình
RBAC: `users ⟷ roles ⟷ permissions` (bảng pivot `role_user`, `permission_role`). Permission slug dạng `resource.action`.

- Cache permission của user trong request (và cache ngắn hạn theo user, xoá khi đổi role).
- `Gate::before`: role `admin` được qua mọi kiểm tra **trừ** các ability đánh dấu "chỉ admin" không cần thiết (admin có toàn quyền theo mockup).
- `Gate::define` tự động cho mọi permission slug → dùng `@can('products.create')`, `->middleware('can:products.create')`.
- Policies cho kiểm tra theo bản ghi: `OrderPolicy` (client chỉ xem đơn của mình), `AddressPolicy`, `ReviewPolicy`, `ProductPolicy`...

## Roles
| Role | Mô tả |
|---|---|
| admin | Toàn quyền, gồm users/roles/permissions, settings, audit logs |
| manager | Nghiệp vụ: sản phẩm, danh mục, thương hiệu, tồn kho, đơn hàng, coupon, banner, review, báo cáo. **Không**: roles/permissions, settings hệ thống, xoá vĩnh viễn user, xem audit log toàn hệ thống |
| client | Mua hàng, account, địa chỉ, đơn của mình, wishlist, review |

## Permission matrix (rút gọn)
| Nhóm | Permissions | Admin | Manager | Client |
|---|---|:-:|:-:|:-:|
| Dashboard | `admin.access`, `dashboard.view` | ✔ | ✔ | ✘ |
| Products | `products.view/create/update/delete/restore` | ✔ | ✔ (delete ✔) | ✘ |
| Categories, Brands | `categories.*`, `brands.*` | ✔ | ✔ | ✘ |
| Inventory | `inventory.view/adjust` | ✔ | ✔ | ✘ |
| Orders | `orders.view/update/cancel/refund` | ✔ | ✔ (refund ✔) | own only (policy) |
| Users/Customers | `users.view`, `users.create/update/block` | ✔ | view + block customer | ✘ |
| Roles/Permissions | `roles.manage` | ✔ | ✘ | ✘ |
| Coupons, Banners | `coupons.*`, `banners.*` | ✔ | ✔ | ✘ |
| Reviews | `reviews.moderate` | ✔ | ✔ | own create |
| Reports | `reports.view` | ✔ | ✔ | ✘ |
| Settings | `settings.view/update` | ✔ | view only | ✘ |
| Audit logs | `audit.view` | ✔ | ✘ | ✘ |

## Enforcement
- Middleware `auth` + `staff` (có permission `admin.access`) cho `/admin`.
- Mỗi route group admin có `can:` rõ ràng; controller gọi `$this->authorize()` khi theo bản ghi.
- Blade ẩn menu bằng `@can`, nhưng **server luôn kiểm tra lại**.
- Đổi role/permission → ghi `audit_logs`.
- Ngăn tự hạ quyền admin cuối cùng / tự khoá tài khoản mình.
- Seeder tạo roles + permissions + 3 tài khoản dev (`admin@example.com`, `manager@example.com`, `client@example.com`; mật khẩu dev sẽ ghi trong README/DEVELOPMENT.md, chỉ dùng local).

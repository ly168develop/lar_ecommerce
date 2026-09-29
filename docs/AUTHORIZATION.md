# AUTHORIZATION (đã implement ở Phase 2)

## Mô hình
RBAC: `users ⟷ roles ⟷ permissions` (bảng pivot `role_user`, `permission_role`). Permission slug dạng `resource.action`. Danh sách permission và gán cho role nằm ở `database/seeders/RolePermissionSeeder.php` (nguồn duy nhất).

## Cơ chế enforcement
| Lớp | Triển khai |
|---|---|
| Gate | `Gate::before` trong `AppServiceProvider`: user bị khoá → từ chối; `admin` → cho phép mọi thứ; user có permission trùng tên ability → cho phép; ngược lại `null` để Policy quyết định. Vì vậy `@can('products.create')`, `can:orders.update`, `$user->can('...')` đều dùng slug permission. |
| Middleware `auth` | Bắt đăng nhập; guest bị chuyển tới `/login`. |
| Middleware `active` | Tài khoản bị khoá khi đang đăng nhập → đăng xuất ngay ở request kế tiếp. |
| Middleware `staff` | Yêu cầu permission `admin.access` cho toàn bộ `/admin` (403 nếu không). |
| Route middleware `can:` | Từng route/group admin khai báo permission rõ ràng (vd `/admin` cần `dashboard.view`). |
| Policies | `OrderPolicy` (client chỉ xem/huỷ đơn của mình; huỷ khi `pending` và `unpaid`), `AddressPolicy` (chủ sở hữu). Thêm policy mới khi có model cần kiểm tra theo bản ghi. |
| Cache | `User::permissions()` query 1 lần/request; gọi `flushPermissionCache()` sau khi đổi role. |

Blade ẩn menu bằng `@can`, nhưng **server luôn kiểm tra lại**.

## Roles
| Role | Mô tả |
|---|---|
| admin | Toàn quyền |
| manager | Nghiệp vụ; **không** có `roles.manage`, `settings.update`, `audit.view`, `users.create`, `users.update` |
| client | Không có permission admin; chỉ thao tác trên dữ liệu của mình qua policy |

## Permission matrix
| Nhóm | Permissions | Admin | Manager | Client |
|---|---|:-:|:-:|:-:|
| Truy cập admin | `admin.access`, `dashboard.view` | ✔ | ✔ | ✘ |
| Products / Categories / Brands | `*.view/create/update/delete/restore` | ✔ | ✔ | ✘ |
| Inventory | `inventory.view/adjust` | ✔ | ✔ | ✘ |
| Orders | `orders.view/update/cancel/refund` | ✔ | ✔ | own (policy) |
| Users | `users.view`, `users.block`, `users.create`, `users.update` | ✔ | view + block | ✘ |
| Roles | `roles.manage` | ✔ | ✘ | ✘ |
| Coupons / Banners | `*.view/create/update/delete` | ✔ | ✔ | ✘ |
| Reviews | `reviews.moderate` | ✔ | ✔ | own create |
| Reports | `reports.view` | ✔ | ✔ | ✘ |
| Settings | `settings.view`, `settings.update` | ✔ | view | ✘ |
| Audit logs | `audit.view` | ✔ | ✘ | ✘ |

## Authentication
- Đăng ký (tạo role `client`, không nhận `role`/`status` từ input), đăng nhập, đăng xuất, quên/đặt lại mật khẩu, xác minh email (`MustVerifyEmail`).
- Đăng nhập: rate limit 5 lần sai / (email + IP), chỉ tài khoản `active`, `session()->regenerate()` sau khi đăng nhập, ghi `last_login_at`.
- Quên mật khẩu: phản hồi giống nhau dù email có tồn tại (chống dò tài khoản); route có `throttle`.
- Mật khẩu: tối thiểu 8 ký tự, chữ + số; production thêm kiểm tra `uncompromised`. Hash bằng cast `hashed` (bcrypt).
- Xác minh email: bắt buộc trước checkout (áp dụng middleware `verified` ở Phase 6).

## Quản lý người dùng (Phase 3)
- `UserPolicy`: manager (chỉ có `users.view`, `users.block`) xem danh sách, khoá/mở khoá **khách hàng**, không đụng tới tài khoản staff; xoá chỉ dành cho admin.
- Rào chắn nghiệp vụ nằm ở `UserSafeguards` (gọi từ các Action) vì `Gate::before` cho admin qua mọi policy:
  - không tự khoá / xoá / đổi vai trò của chính mình;
  - luôn còn ít nhất một admin đang hoạt động (không hạ, khoá, xoá admin cuối cùng);
  - đổi email ⇒ mất trạng thái đã xác minh; khoá/xoá ⇒ xoá session của user (đăng xuất ngay).
- Vai trò `admin` không chỉnh được ma trận quyền (luôn toàn quyền). Đổi quyền của role khác ⇒ audit `permission_change`.
- Mọi thao tác trên đều ghi `audit_logs` qua `AuditLogger` (mật khẩu/token bị che). Chỉ admin xem được `/admin/audit-logs` (`audit.view`).

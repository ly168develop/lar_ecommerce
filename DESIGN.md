# DESIGN

Hệ thống thiết kế hiện hành, trích từ `resources/scss/`. Khi đổi, sửa ở `_variables.scss` rồi cập nhật file này.

## Màu

| Token | Giá trị | Dùng cho |
|---|---|---|
| `$primary` | `#12457a` | Nút chính, liên kết, logo, tiêu điểm |
| `$secondary` / chữ phụ | `#5f6b7a` | Chữ phụ, placeholder (5.4:1 trên trắng) |
| `$danger` | `#d32f2f` | Giá khuyến mãi, nhãn giảm giá, lỗi (4.98:1 trên trắng) |
| `$success`, `$info`, `$warning` | `#3f7d4e`, `#2f6f8f`, `#c98a1b` | Trạng thái, icon danh mục |
| `$light` | `#f2f6fb` | Nền khối xen kẽ |
| `$body-bg` / `$body-color` | `#ffffff` / `#16233a` | Nền và chữ |
| `$border-color` | `#e3e9f1` | Viền, đường kẻ |

Mặc định tương phản: chữ thường ≥ 4.5:1, chữ lớn ≥ 3:1. Không đặt chữ trắng lên nền gradient sáng.

## Chữ

- **DM Sans** (biến thiên, tự host): toàn site; tiêu đề đậm 700–800, `text-wrap: balance` cho h1–h3.
- **Caveat**: chỉ cho dòng chữ viết tay trên banner.
- Cỡ gốc 15px (`0.9375rem`), dòng 1.6; số dùng `tabular-nums`.
- Logo: in nghiêng đậm 800, `translate="no"`.

## Hình khối và chiều sâu

- Bo góc: 8px (điều khiển), 12px (thẻ), tối đa 16px (hero, thẻ đăng nhập); nút tròn dùng cho ô tìm kiếm.
- Chiều sâu khai báo một lần: viền **hoặc** bóng đổ, không cả hai. Thẻ thường: viền 1px; thẻ nổi (đăng nhập): bóng mềm.

## Khoảng cách

Nhịp dọc trang chủ 3.5rem (2.5rem trên điện thoại). Lưới Bootstrap, khoảng cách `g-2`/`g-3`. Vùng bấm tối thiểu 36px cho icon, 24px là mức sàn.

## Chuyển động

Một vài chuyển động có chủ đích: zoom ảnh sản phẩm (0.4s), submenu mờ + trượt (0.2s), hover thẻ. `prefers-reduced-motion` được tôn trọng, trừ hai ngoại lệ trang trí nhỏ ở trên (`_shop.scss`, `_home.scss`).

## Component

Blade: `x-ui.*` (button, input, select, textarea, checkbox, radio, file, card, table, badge, alert, modal, confirm-modal, dropdown, tabs, breadcrumb, empty-state, loading, skeleton, toast-container, stat, chart) và `x-shop.*` (card, tile, image, price, stars, stock, wishlist-button). Thành phần phân trang dùng giao diện Bootstrap 5.

## Bề mặt trình duyệt

`::selection`, `caret-color`, `accent-color`, `text-underline-offset`, `touch-action: manipulation`, `overscroll-behavior: contain` cho modal/offcanvas/dropdown, `scroll-padding-top` cho header dính (xem `_base.scss`).

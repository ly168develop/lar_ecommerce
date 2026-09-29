# UI/UX (đề xuất chiến lược)

> Impeccable / Vercel Web Design Guidelines / Browser-Skills chưa có trong môi trường (xem PROJECT_ANALYSIS.md §4). Dưới đây là nguyên tắc tương đương; sẽ đối chiếu lại khi có tài liệu gốc.

## Stack
Bootstrap 5.3.8 (Sass) + Blade components + Vite. Tuỳ biến bằng biến Sass (`$primary`, `$font-family-sans-serif`, `$border-radius`, spacing…) để không trông như template Bootstrap mặc định: bảng màu riêng, typography riêng (font web tự chọn, scale rõ), bo góc/đổ bóng tiết chế, ảnh sản phẩm là trọng tâm. Hỗ trợ dark mode qua `data-bs-theme` ở admin (tuỳ chọn).

## Nguyên tắc
- **Typography & hierarchy**: 1 scale nhất quán, tối đa 2 font, line-height thoải mái, số/giá dùng tabular-nums.
- **Spacing**: hệ 4/8px của Bootstrap spacers; khoảng thở rộng ở storefront, dày hơn ở admin.
- **Accessibility**: semantic HTML, label cho mọi input, focus ring rõ, tương phản ≥ 4.5:1, điều hướng bàn phím, `aria-*` cho modal/dropdown/toast, tôn trọng `prefers-reduced-motion`.
- **Responsive**: mobile-first; bảng admin chuyển dạng card/scroll ngang trên mobile; filter storefront dạng offcanvas trên mobile.
- **Trạng thái**: loading (skeleton/spinner, disable nút khi submit), empty state có hành động gợi ý, error state thân thiện, toast/flash nhất quán, validation inline giữ old input.
- **Forms**: nhãn trên input, hint, lỗi cạnh field, `autocomplete`/`inputmode` đúng, không chặn paste.
- **Tables (admin)**: sort, filter, phân trang, bulk action an toàn, xác nhận khi xoá.
- **Hiệu năng**: ảnh lazy + kích thước cố định (tránh layout shift), chỉ import phần Bootstrap JS/Sass cần dùng nếu cần giảm bundle.

## Design system (Blade components `x-ui.*`)
Button, Input, Select, Textarea, Checkbox, Radio, Modal, Dropdown, Toast, Alert, Badge, Card, Table, Pagination, Breadcrumb, Tabs, Empty State, Loading State, Skeleton. Xây dựng ở Phase 3 (admin) và dùng lại cho client (Phase 5).

## Layouts
- `layouts/client`: header (logo, search, cart, account), mega-menu danh mục, footer.
- `layouts/admin`: sidebar (theo permission), topbar, breadcrumb, khu vực nội dung.
- `layouts/auth`: đơn giản, tập trung form.

## Audit (Phase 13)
Kiểm tra lại toàn bộ theo checklist trên bằng browser (mobile/tablet/desktop) và công cụ a11y (axe/Lighthouse).

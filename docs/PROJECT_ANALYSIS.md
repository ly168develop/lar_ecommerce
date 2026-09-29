# PROJECT ANALYSIS (Phase 0 — Discovery)

> Trạng thái: **đề xuất, chờ review**. Chưa có feature nào được implement.
> Nguồn requirement: `mockup/laravel_ecommerce_claude_code_master_prompt.docx`.

## 1. Mục tiêu

Website bán hàng production-ready: Laravel + MySQL + Blade (server-side rendering), gồm 2 khu vực **Client** (storefront) và **Admin** (back-office), 3 role: Admin, Manager, Client.

## 2. Môi trường hiện tại (đã kiểm tra)

| Hạng mục | Giá trị |
|---|---|
| OS | Windows 11, Laragon |
| PHP | 8.3.16 (CLI). Extensions: curl, fileinfo, gd, intl, mbstring, openssl, pdo_mysql, zip (đã bật) |
| Composer | 2.9.3 |
| Node / npm | 22.23.1 / 10.9.8 |
| Laravel | 13.33.0 |
| MySQL | 8.4.3 (Laragon), port **3307**, DB `laravel_ecommerce` (utf8mb4_unicode_ci), user `root`, không mật khẩu (chỉ dev) |
| Frontend build | Vite 8 + `laravel-vite-plugin` 3.2 |
| CSS | **Bootstrap 5.3.8** + Sass + `@popperjs/core` (thay Tailwind theo yêu cầu) |
| Test | PHPUnit 12 (2 test mặc định pass) |
| Dev tools có sẵn | Laravel Pint, Pail, Tinker, Collision, Mockery |
| Git | Chưa `git init` |

## 3. Cấu trúc hiện tại

Laravel skeleton mặc định. Migrations có sẵn: `users`, `cache`, `jobs` (đã chạy trên MySQL). Session/cache/queue dùng driver `database`. `resources/scss/app.scss` import Bootstrap; `resources/js/app.js` khởi tạo Bootstrap JS. View duy nhất: `welcome.blade.php`.

## 4. Skills / công cụ được yêu cầu trong mockup

Mockup yêu cầu **Impeccable**, **Vercel Web Design Guidelines**, **Browser-Skills**.

- Kiểm tra: không có trong `~/.claude/skills`, không có trong project, và không nằm trong danh sách skill của session này.
- **Chưa thể "đọc documentation" của chúng.** Cần bạn cung cấp nguồn (repo/URL/cách cài), hoặc tôi sẽ áp dụng các nguyên tắc tương đương (xem `UI_UX.md`) và ghi rõ đây là bản thay thế.
- Browser test: có thể dùng browser pane tích hợp của Claude để kiểm tra thủ công; Laravel Dusk là lựa chọn cho browser test tự động (cần Chrome/chromedriver) — quyết định ở Phase 12.

## 5. Rủi ro / lưu ý

1. Mockup dự kiến `app/Repositories` — chỉ dùng cho truy vấn phức tạp (catalog search, reports); CRUD thường dùng Eloquent trực tiếp trong Service/Action để tránh over-engineer (rule #3 của mockup).
2. `roles/permissions` tự xây (bảng pivot theo mockup) thay vì `spatie/laravel-permission`, do mockup liệt kê rõ `role_user`, `permission_role`. Nếu bạn muốn dùng Spatie thì báo lại.
3. Tiền tệ: đề xuất lưu integer (đơn vị nhỏ nhất, VND không có số lẻ) để tránh sai số float — cần bạn xác nhận (xem câu hỏi mở).
4. Auth: dùng auth tự xây bằng Blade (không dùng starter kit Livewire/React) để giữ đúng stack Blade thuần.
5. Session/cache/queue đang là `database`; production có thể chuyển Redis.

## 6. Câu hỏi mở cần bạn quyết định

1. Tiền tệ & locale chính: **VND / tiếng Việt** (có thêm đa ngôn ngữ không)?
2. Một hay nhiều kho hàng? (đề xuất: 1 kho, schema `inventories` có `warehouse_id` nullable-ready → xem DATABASE.md; hiện đề xuất **không** có warehouse).
3. Variant model: chỉ cần tổ hợp thuộc tính đơn giản (size/color) hay hệ thống attribute đầy đủ? (đề xuất: JSON `options` trên variant).
4. Thuế (VAT) tính thế nào: giá đã gồm thuế hay cộng thêm? Phí ship: flat rate / theo vùng / theo trọng lượng?
5. Email verification bắt buộc trước khi checkout?
6. Cung cấp nguồn cho Impeccable / Vercel guidelines / Browser-Skills (mục 4).
7. Có dùng Git ngay (init + commit theo phase)?

## 7. Tài liệu đề xuất (Phase 0)

| File | Nội dung |
|---|---|
| [ARCHITECTURE.md](ARCHITECTURE.md) | Kiến trúc thư mục, layering, routing, quy ước |
| [DATABASE.md](DATABASE.md) | Schema đề xuất |
| [DATABASE_ERD.md](DATABASE_ERD.md) | ERD Mermaid |
| [AUTHORIZATION.md](AUTHORIZATION.md) | Role/permission model |
| [ORDER_FLOW.md](ORDER_FLOW.md) | Order lifecycle |
| [PAYMENT.md](PAYMENT.md) | Payment abstraction |
| [INVENTORY.md](INVENTORY.md) | Inventory architecture |
| [TESTING.md](TESTING.md) | Chiến lược test |
| [UI_UX.md](UI_UX.md) | Chiến lược UI/UX + design system |

Các file còn lại trong danh sách docs của mockup (API, SECURITY, SEO, DEPLOYMENT, DEVELOPMENT, CHANGELOG, TODO) sẽ tạo khi tới phase liên quan.

# UI/UX

Cập nhật: 02/10/2026 (Phase 13). Giao diện cửa hàng theo mockup StyleShop; khu quản trị dùng chung bộ màu và component.

## 1. Nền tảng

- Bootstrap 5.3.8 (Sass) + Bootstrap Icons + Blade components `x-ui.*` / `x-shop.*` + Vite.
- Mọi giá trị thiết kế nằm ở `resources/scss/_variables.scss` (biến Sass ghi đè Bootstrap); style theo vùng: `_base`, `_shop`, `_home`, `_auth`, `_admin`.
- Font: **DM Sans** (toàn site) và **Caveat** (chỉ dòng chữ viết tay trên banner), tự host qua `@fontsource` — không gọi Google Fonts.

## 2. Bảng thiết kế

| Token | Giá trị | Ghi chú |
|---|---|---|
| `$primary` | `#12457a` | Xanh navy; nút chính, liên kết, logo |
| `$danger` | `#d32f2f` | Giá khuyến mãi, nhãn giảm giá, lỗi — tương phản 4.98:1 trên nền trắng |
| `$light` | `#f2f6fb` | Nền khối xen kẽ, thẻ phụ |
| Bo góc | 0.5 / 0.75rem | Thẻ, nút, ô nhập |
| Khoảng cách khối trang chủ | 3.5rem (2.5rem trên mobile) | `.home-section` |

## 3. Các màn hình đã thiết kế

- **Header**: thanh tiện ích (miễn phí vận chuyển, đổi trả, thanh toán an toàn), logo, ô tìm kiếm bo tròn, thông báo/yêu thích/giỏ hàng/tài khoản (chỉ icon); menu danh mục mở submenu khi di chuột hoặc focus bàn phím (có hiệu ứng mờ + trượt); header dính khi cuộn.
- **Mobile**: nút menu (☰) mở danh sách xếp dọc, các nhóm danh mục mở rộng theo từng mục.
- **Trang chủ**: hero (banner tải lên hoặc slide mặc định; bố cục toàn khung / ảnh trái / ảnh phải, chữ chỉnh được từ admin), danh mục tròn, 3 banner khuyến mãi, SALE, nổi bật, bán chạy, danh mục, đánh giá, blog, đăng ký nhận ưu đãi.
- **Thẻ sản phẩm**: khung ảnh vuông cố định (ảnh phủ kín, không méo), phóng to nhẹ khi hover (kể cả khi hệ điều hành bật "giảm chuyển động"), ô chưa có ảnh hiện icon ở giữa.
- **Đăng nhập / đăng ký / quên mật khẩu**: chia đôi (panel thương hiệu + form), nút hiện/ẩn mật khẩu, nút Google.
- **Admin**: sidebar theo quyền, bảng cuộn ngang trong khung riêng trên màn hình nhỏ, biểu đồ báo cáo.

## 4. Kết quả rà soát truy cập và responsive (02/10/2026)

Quét bằng script trong trình duyệt tích hợp trên các trang chính ở **1280px** và **375px**:
cửa hàng (trang chủ, danh sách, chi tiết sản phẩm, giỏ hàng, tài khoản), xác thực (đăng nhập, đăng ký, quên mật khẩu), admin (tổng quan, sản phẩm, đơn hàng, người dùng, tồn kho, mã giảm giá, đánh giá, báo cáo, nhật ký).

| Tiêu chí | Kết quả cuối |
|---|---|
| Ngôn ngữ trang (`lang="vi"`) | Đạt |
| Đúng một `<h1>` mỗi trang | Đạt (admin trước đó **không có** `<h1>`: đã sửa) |
| Không nhảy cấp tiêu đề | Đạt (footer `h3` → `h2`) |
| Ảnh có `alt` | Đạt |
| Mọi ô nhập có nhãn | Đạt |
| Nút/liên kết có tên truy cập | Đạt (các liên kết ảnh trùng lặp đã `aria-hidden`) |
| Landmark (`header`, `nav`, `main`, `footer`) và liên kết "Bỏ qua đến nội dung" | Đạt |
| ID trùng lặp | Không có |
| Không tràn ngang ở 375px | Đạt (sau các sửa ở mục 5) |
| Vùng bấm tối thiểu 24×24px (WCAG 2.2) | Đạt cho nút/icon; còn lại là liên kết văn bản nội dòng (được miễn) |
| Tương phản chữ ≥ 4.5:1 (AA) | Đạt sau khi sửa (mục 5) |
| `prefers-reduced-motion` | Tôn trọng; chỉ ngoại lệ hiệu ứng zoom ảnh và submenu (nhỏ, trang trí) |
| Bàn phím | Submenu mở bằng focus; skip-link; focus ring Bootstrap giữ nguyên |

Các phép đo là tự động; chưa thay thế kiểm thử bằng trình đọc màn hình thật (NVDA/VoiceOver).

## 5. Lỗi giao diện/truy cập đã sửa trong Phase 13

1. **Icon header nhỏ** (19×30px) → vùng bấm tối thiểu 36×36px.
2. **Tương phản thấp**: đỏ giảm giá `#e53935` (4.23:1) → `#d32f2f` (4.98:1); chữ trắng trên nút vàng → chữ tối; banner "Phong cách cho mọi cá tính" chữ trắng trên nền gradient sáng → gradient navy đậm.
3. **Footer**: `h3` ngay sau `h1` → `h2`.
4. **Admin không có `<h1>`** → tiêu đề trang là `<h1>`; thẻ card không còn `<h2>` rỗng khi chỉ có nút hành động.
5. **Bảng admin làm tràn trang trên điện thoại** → component `x-ui.table` luôn bọc `.table-responsive`; phần tử `position:absolute` bên trong bảng không còn kéo giãn trang.
6. **Form lọc admin** dùng `.row` có padding gây tràn 3px → `m-0`.
7. **Toast** cố định 350px tràn màn hình 375px → giới hạn theo chiều rộng khung nhìn; bỏ `style` inline.
8. **Thông báo lỗi checkout** khó hiểu → câu tiếng Việt rõ ràng.
9. **Trang chủ chỉ có ảnh banner** không có `<h1>` → thêm `<h1>` ẩn từ tiêu đề banner.

## 6. Trạng thái giao diện

- **Đang tải**: nút submit bị khoá và hiện spinner sau khi gửi form (chống gửi đôi).
- **Rỗng**: component `x-ui.empty-state` có tiêu đề + gợi ý hành động (giỏ hàng, yêu thích, đơn hàng, tìm kiếm không kết quả).
- **Lỗi**: lỗi nằm cạnh từng ô (`aria-invalid`, `aria-describedby`), lỗi nghiệp vụ hiện bằng toast `role="alert"`; trang 404/403/419/500 tiếng Việt.

## 7. Chưa làm / việc cần làm

- Ảnh thật cho hero/khuyến mãi/blog/danh mục (đang dùng gradient + icon).
- Các khối SALE / nổi bật / đánh giá cuộn ngang bằng mũi tên như mockup (hiện là lưới tĩnh).
- Dark mode (tuỳ chọn).
- Kiểm thử với trình đọc màn hình thật; kiểm thử trên thiết bị iOS/Android thật.

## 8. Skill thiết kế đã cài (02/10/2026)

Cài vào dự án (`.claude/skills/`, khoá phiên bản trong `skills-lock.json`):

| Skill | Nguồn | Dùng cho |
|---|---|---|
| **Impeccable** 4.5 | `pbakaus/impeccable` | Nguyên tắc và lệnh thiết kế (`critique`, `audit`, `polish`, `harden`, `layout`, `typeset`…). Đọc `PRODUCT.md` và `DESIGN.md` ở gốc dự án |
| **Web Design Guidelines** | `vercel-labs/agent-skills` | Rà soát mã giao diện theo Vercel Web Interface Guidelines, báo lỗi dạng `file:dòng` |

"Browser-Skills": dùng trình duyệt tích hợp của Claude (đã dùng cho Phase 12–13), không cài thêm.

Lưu ý bảo mật: Impeccable có script khởi chạy (`scripts/impeccable`) tải một file nhị phân từ trang phát hành ở lần chạy đầu. Chưa chạy; khi cần lệnh dùng engine (ví dụ `context`, `hooks`), phải đồng ý việc tải đó trước. Skill có chế độ dự phòng đọc thẳng `PRODUCT.md`/`DESIGN.md`.

### Kết quả áp dụng lần đầu

**Web Interface Guidelines** (quét `resources/views`, `resources/scss`, `resources/js`) — đã sửa:

- Thiếu `<meta name="theme-color">`.
- Placeholder ô tìm kiếm admin không kết thúc bằng "…".
- Ô email chưa tắt `spellcheck` / `autocapitalize`.
- Biểu mẫu admin (tên, email, điện thoại của người khác) có thể bị trình duyệt điền dữ liệu của chính nhân viên → `autocomplete="off"`.
- Thiếu `touch-action: manipulation`, `overscroll-behavior: contain` (modal, offcanvas, dropdown), `text-wrap: balance`, `overflow-wrap` cho tên dài.
- Header dính che neo `#home-blog`, `#contact` và phần tử đang focus → `scroll-padding-top`.
- Tên thương hiệu thiếu `translate="no"`.
- Biểu mẫu admin không cảnh báo khi rời trang với thay đổi chưa lưu.

Đạt sẵn: không `transition: all`, không `outline: none`, không chặn zoom, ảnh có kích thước, nút icon có `aria-label`, nhãn cho mọi ô nhập, hành động xoá có hộp xác nhận.

**Impeccable (craft floor)** — đã sửa:

- Màu chữ placeholder 3.7:1 → 5.4:1 (`$input-placeholder-color`).
- Thẻ đăng nhập là "ghost card" (viền 1px dưới bóng rộng) → chỉ còn bóng.
- Bo góc hero/thẻ đăng nhập 18px → 16px (thẻ giữ trong 12–16px).
- Bề mặt trình duyệt chưa theo palette → `::selection`, `caret-color`, `accent-color`, `text-underline-offset`.

Giữ nguyên có chủ đích vì **brief (mockup) thắng**: dòng nhỏ phía trên tiêu đề hero, lưới danh mục tròn có icon.

Chưa làm: preload font (tên file Vite có băm, cần plugin), `Intl` cho ngày/tiền (định dạng làm ở máy chủ), `autofocus` ở trang đăng nhập/đăng ký trên điện thoại.

## 9. Luồng mua hàng và khu tài khoản được thiết kế lại (02/10/2026)

Theo Impeccable các trang này thuộc chế độ **Operate** (hoàn thành một tác vụ): ưu tiên dễ quét, nhất quán, rõ trạng thái, ít trang trí.

| Trang | Thay đổi |
|---|---|
| Chi tiết sản phẩm | Bộ ảnh dính khi cuộn (desktop), danh sách cam kết (miễn phí vận chuyển theo cài đặt, đổi trả 7 ngày, thanh toán an toàn), mô tả giới hạn 70 ký tự/dòng, lỗi của form có `role="alert"` |
| Giỏ hàng | Ảnh sản phẩm, tóm tắt đơn dính khi cuộn, **thanh tiến độ đến mức miễn phí vận chuyển** (phần tử `<progress>` gốc), hộp xác nhận trước khi "Xoá toàn bộ giỏ hàng" |
| Thanh toán | Địa chỉ và phương thức thanh toán là **thẻ chọn bấm được toàn bộ** (không còn vùng chết), ảnh sản phẩm trong tóm tắt, tóm tắt dính, sửa câu "đồng ý thanh toán khi nhận hàng" (sai khi chọn chuyển khoản) |
| Tài khoản | Khung có **menu bên** dùng chung cho Tổng quan, Đơn hàng, Sổ địa chỉ, Yêu thích, Thông báo (trên điện thoại thành một hàng cuộn ngang); trang Tổng quan có form **sửa họ tên, điện thoại** và **đổi mật khẩu** (hỏi mật khẩu hiện tại, mật khẩu mới phải khác, ghi audit log) và 3 đơn gần nhất |
| Biểu mẫu (toàn site) | Sau khi gửi lỗi, con trỏ chuyển tới ô lỗi đầu tiên |

Email không sửa được ở trang tài khoản (đổi email cần luồng xác minh lại, chưa làm).
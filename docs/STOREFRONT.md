# STOREFRONT (Phase 5)

## Trang và route
| URL | Mô tả |
|---|---|
| `/` | Trang chủ: hero, danh mục gốc, Nổi bật, Đang giảm giá, Mới về |
| `/products` | Danh sách sản phẩm: tìm kiếm, lọc, sắp xếp, phân trang (12/trang) |
| `/categories` | Cây danh mục đang hiển thị |
| `/categories/{slug}` | Danh sách theo danh mục (gồm cả danh mục con), breadcrumb, chip danh mục con |
| `/products/{slug}` | Chi tiết: gallery, giá, chọn biến thể, tồn kho, mô tả, liên quan |
| `/wishlist` (auth) | Danh sách yêu thích; `POST/DELETE /wishlist/{slug}` để thêm/bỏ |

Route model binding theo `slug`. Chưa có nút giỏ hàng (Phase 6) và đánh giá (Phase 9).

## Quy tắc hiển thị (`CatalogRepository::visible()`)
Sản phẩm chỉ hiển thị khi `status = active` **và** danh mục của nó `active` (chưa xoá mềm). Bản nháp/lưu trữ/danh mục ẩn/đã xoá ⇒ không xuất hiện ở listing, wishlist, liên quan và trả 404 ở trang chi tiết. Không có chế độ xem trước cho staff (có thể thêm sau).

## Tìm kiếm / lọc / sắp xếp
- Từ khoá: tách từ, **mọi từ** phải khớp tên, mô tả ngắn hoặc SKU (`LIKE`, collation `utf8mb4_unicode_ci` nên không phân biệt dấu: "ao" khớp "Áo"). Ký tự đặc biệt bị loại; truy vấn toàn ký tự đặc biệt ⇒ không có kết quả.
- Lọc: thương hiệu, khoảng giá, còn hàng. Giá lọc/sắp xếp là **giá hiệu lực** (`CASE` SQL tương đương `Product::currentPrice()`, đồng hồ lấy từ PHP để khớp múi giờ ứng dụng).
- Sắp xếp: mới nhất, giá tăng/giảm, tên A–Z. Tham số sai (sort, giá không phải số, page < 1) ⇒ lỗi validation.
- Quyết định: dùng `LIKE` thay vì FULLTEXT vì FULLTEXT InnoDB chỉ thấy dữ liệu đã commit (không test được trong transaction) và `LIKE` đã đủ cho catalog vừa; sẽ đo lại và cân nhắc FULLTEXT ở Phase 11 (index đã có sẵn trên `products(name, short_description)`).

## Biến thể trên trang chi tiết
- Chỉ biến thể đang bán; hết hàng thì radio bị vô hiệu. Biến thể có giá riêng dùng giá đó (`ProductVariant::effectivePrice()`), không có thì theo sản phẩm.
- Đổi lựa chọn cập nhật giá, tồn kho và SKU bằng các `<template>` do server render (JS không tự định dạng tiền). Không dùng JS thì vẫn xem được biến thể mặc định.

## SEO
- `<title>`/meta description: ưu tiên `seo_title`/`seo_description`, sau đó tên/mô tả.
- `<x-seo>`: canonical, Open Graph, Twitter card. Canonical của listing bỏ query (chỉ giữ `page`); trang có tìm kiếm/lọc/sắp xếp thêm `noindex,follow`.
- JSON-LD `Product` (giá thấp nhất, tiền tệ VND, còn/hết hàng) được nhúng an toàn (`JSON_HEX_TAG`).
- Sitemap và robots.txt: Phase 11.

## Wishlist
Chỉ người dùng đăng nhập; khách thấy liên kết tới trang đăng nhập. Chỉ thêm được sản phẩm đang hiển thị; thêm lặp không tạo bản ghi trùng; mỗi người chỉ thấy/sửa danh sách của mình. Số lượng hiện ở header.

## Giao diện
- Component `x-shop.card|image|price|stock|wishlist-button`, `x-seo`. Ảnh dùng `loading="lazy"`, có kích thước cố định (tránh nhảy layout); ảnh đầu trang chi tiết tải ưu tiên. Chưa có ảnh ⇒ ô placeholder.
- Bộ lọc là offcanvas trên mobile (`offcanvas-lg`), sidebar trên desktop. Menu danh mục lấy từ view composer (`layouts.client`).

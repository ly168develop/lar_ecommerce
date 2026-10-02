# SEO & PERFORMANCE (Phase 11 — phần đã làm)

- `/robots.txt` động: ngoài production chặn toàn bộ (`Disallow: /`); production chặn `/admin /cart /checkout /account /orders /wishlist /notifications /login /register /payments /webhooks…` và trỏ tới sitemap.
- `/sitemap.xml` động (trang chủ, danh mục đang hiển thị, sản phẩm hiển thị, có `lastmod`), cache 1 giờ, tự làm mới khi catalog thay đổi. Giới hạn 50.000 URL/tệp (vượt thì cần sitemap index).
- `noindex,nofollow` cho trang đăng nhập/đăng ký, giỏ hàng, thanh toán, tài khoản, đơn hàng, yêu thích, thông báo, admin; trang lọc/tìm kiếm đã `noindex` từ Phase 5.
- Structured data: `WebSite` + `SearchAction` (trang chủ), `BreadcrumbList` (danh mục, sản phẩm), `Product` + `aggregateRating`. JSON được escape chống thoát khỏi thẻ script.
- Cache có phiên bản (`CatalogCache`): menu danh mục, khối trang chủ, sitemap; mọi thay đổi Product/Variant/Image/Inventory/Category/Brand/Review tăng phiên bản nên không bao giờ đọc dữ liệu cũ. Trang chi tiết, giỏ hàng, kho không cache.
- `Model::preventLazyLoading()` bật ngoài production; test đếm số truy vấn để chặn N+1 (đã tìm và sửa một N+1 ở danh sách sản phẩm: `select()` đặt sau `withSum()` làm mất cột tồn kho).
- Ảnh chính trang chi tiết `fetchpriority="high"`, ảnh khác lazy + có width/height. Index mới: `orders(status, placed_at)`, `carts(updated_at)`.

## Rà soát sau khi thiết kế lại trang chủ (02/10/2026)

- Trang chủ luôn có đúng một `<h1>`: tiêu đề của slide đầu; nếu hero chỉ là ảnh thì thêm `<h1 class="visually-hidden">` lấy từ tiêu đề banner.
- JSON-LD dùng `'@'.'context'` trong Blade vì Laravel 13 coi `@context` là directive (test `test_home_json_ld_is_valid_json_with_context`).
- Ảnh sản phẩm có `width`/`height`, `loading="lazy"`, ảnh đầu hero `fetchpriority="high"`.

## Hiệu năng trang chủ

| | Trước | Sau |
|---|---|---|
| Số truy vấn `/` | 52 | 18 |
| Số truy vấn `/products` | 22 | 10 |

Nguyên nhân: `SettingsService` không phải singleton nên mỗi `Settings::get()` trong view đọc cache lại; `CatalogCache::version()` đọc cache cho từng lần gọi; trang chủ nạp danh mục/thương hiệu cho thẻ nhỏ không dùng và một danh sách `latest` không hiển thị. Đã sửa: singleton theo request (`CatalogCache` ghi nhớ trong container, xoá khi `bump()` và đầu mỗi request), tham số `compact` cho thẻ nhỏ, bỏ truy vấn thừa. Test `test_home_query_count_stays_small_and_independent_of_catalog_size` giữ ngưỡng.

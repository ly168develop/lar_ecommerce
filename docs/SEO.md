# SEO & PERFORMANCE (Phase 11 — phần đã làm)

- `/robots.txt` động: ngoài production chặn toàn bộ (`Disallow: /`); production chặn `/admin /cart /checkout /account /orders /wishlist /notifications /login /register /payments /webhooks…` và trỏ tới sitemap.
- `/sitemap.xml` động (trang chủ, danh mục đang hiển thị, sản phẩm hiển thị, có `lastmod`), cache 1 giờ, tự làm mới khi catalog thay đổi. Giới hạn 50.000 URL/tệp (vượt thì cần sitemap index).
- `noindex,nofollow` cho trang đăng nhập/đăng ký, giỏ hàng, thanh toán, tài khoản, đơn hàng, yêu thích, thông báo, admin; trang lọc/tìm kiếm đã `noindex` từ Phase 5.
- Structured data: `WebSite` + `SearchAction` (trang chủ), `BreadcrumbList` (danh mục, sản phẩm), `Product` + `aggregateRating`. JSON được escape chống thoát khỏi thẻ script.
- Cache có phiên bản (`CatalogCache`): menu danh mục, khối trang chủ, sitemap; mọi thay đổi Product/Variant/Image/Inventory/Category/Brand/Review tăng phiên bản nên không bao giờ đọc dữ liệu cũ. Trang chi tiết, giỏ hàng, kho không cache.
- `Model::preventLazyLoading()` bật ngoài production; test đếm số truy vấn để chặn N+1 (đã tìm và sửa một N+1 ở danh sách sản phẩm: `select()` đặt sau `withSum()` làm mất cột tồn kho).
- Ảnh chính trang chi tiết `fetchpriority="high"`, ảnh khác lazy + có width/height. Index mới: `orders(status, placed_at)`, `carts(updated_at)`.

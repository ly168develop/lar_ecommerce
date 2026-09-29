# CATALOG (Phase 4)

## Danh mục (`categories`)
- Cây tối đa `config('shop.category_max_depth')` = 3 cấp. `CategoryTree` kiểm tra: không chọn chính nó/con cháu làm cha, không vượt độ sâu khi di chuyển cả nhánh.
- Slug tự sinh từ tên (unique, tính cả bản ghi đã xoá mềm vì unique index tính chúng), có thể nhập tay (`[a-z0-9-]`).
- Xoá mềm; **không xoá** được danh mục còn danh mục con hoặc còn sản phẩm. Khôi phục con của danh mục cha đã xoá ⇒ chuyển lên cấp gốc.
- Ảnh (tuỳ chọn), SEO title/description, trạng thái hiển thị, thứ tự.

## Thương hiệu (`brands`)
Tên, slug, logo, mô tả, SEO, trạng thái. Xoá mềm; không xoá khi còn sản phẩm.

## Sản phẩm (`products`)
- Trường: tên, slug, SKU (`[A-Za-z0-9._-]`, unique), mô tả ngắn/dài (văn bản thuần, luôn escape khi hiển thị), giá gốc / khuyến mãi / giá vốn (integer VND), cửa sổ khuyến mãi (bắt đầu/kết thúc), danh mục, thương hiệu, trạng thái (draft/active/archived), nổi bật, SEO.
- `Product::currentPrice()` / `isOnSale()`: **nguồn giá duy nhất** (server luôn tính lại): khuyến mãi chỉ áp dụng khi `sale_price < price` và trong cửa sổ thời gian.
- `has_variants`, `rating_avg`, `rating_count` không nhận từ form (không nằm trong input hợp lệ / do service quản lý).
- Ảnh: tối đa 8/sản phẩm, ảnh đầu là ảnh đại diện, đặt lại đại diện, xoá ảnh (xoá luôn tệp + thumbnail, ảnh kế tiếp lên đại diện).
- Biến thể (`product_variants`): tên, SKU unique, thuộc tính dạng `Tên: Giá trị; Tên: Giá trị` (lưu JSON `options`), giá riêng/khuyến mãi tuỳ chọn (trống = theo sản phẩm), đang bán/ẩn, tồn kho riêng. `has_variants` do hệ thống tự cập nhật. Lưu ý MySQL JSON không giữ thứ tự khoá.
- Mọi thao tác create/update/delete/restore/ảnh/biến thể ghi `audit_logs` (update chỉ lưu các trường thay đổi).

## Upload ảnh (`ImageUploadService`)
1. Validation ở FormRequest: `mimes:jpg,jpeg,png,webp`, tối đa 2MB.
2. Service không tin tên/MIME của client: dò loại thật bằng `getimagesize`, chỉ chấp nhận JPEG/PNG/WebP, giải mã và **mã hoá lại bằng GD** (loại bỏ EXIF và mọi dữ liệu nối thêm, kể cả mã PHP), giới hạn cạnh dài 2000px, tạo thumbnail 400px.
3. Tên tệp ngẫu nhiên (UUID) + phần mở rộng theo loại thật, thư mục `products|categories|brands/YYYY/MM/`.
4. Lưu qua `Storage::disk(config('shop.image_disk'))` (`SHOP_IMAGE_DISK`, mặc định `public`) ⇒ chuyển S3/CDN chỉ cần đổi cấu hình; DB chỉ lưu đường dẫn tương đối. URL lấy qua `Media::url($path, $thumb)`.
5. Cần `php artisan storage:link` khi dùng disk `public`.

## Dữ liệu mẫu
`CatalogSeeder` (chạy trong `migrate --seed` khi không phải production): 3 danh mục gốc + 7 danh mục con, 5 thương hiệu, 28 sản phẩm (có sản phẩm nổi bật, khuyến mãi, nháp, một sản phẩm có biến thể) kèm tồn kho. Idempotent theo slug/SKU. Chưa có ảnh (giao diện hiển thị placeholder).

## Quyền
`categories.*`, `brands.*`, `products.*` (view/create/update/delete/restore), `inventory.view/adjust`. Ảnh & biến thể yêu cầu `products.update`.

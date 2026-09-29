# CART & CHECKOUT (Phase 6)

## Nguyên tắc
Server là nguồn sự thật duy nhất cho giá, giảm giá, phí ship, thuế và tồn kho. Trình duyệt chỉ gửi *ý định* (sản phẩm, số lượng, địa chỉ, phương thức thanh toán). `cart_items.unit_price_snapshot` chỉ để so sánh/hiển thị "giá đã đổi"; mọi tổng tiền được tính lại bởi `PriceCalculator` mỗi lần xem giỏ và mỗi lần đặt hàng.

## Giỏ hàng
- Khách vãng lai: giỏ lưu ở DB, id nhớ trong session (`cart_id`). Người đăng nhập: một giỏ theo `user_id`.
- Đăng nhập/đăng ký ⇒ listener `MergeGuestCart` (sự kiện `Login`) gộp giỏ khách vào giỏ user (cộng số lượng, cắt theo tồn kho; dòng đã hết hàng bị bỏ chứ không làm hỏng đăng nhập). Giỏ khách nhàn rỗi > 30 ngày bị `carts:prune` xoá (chạy hằng ngày).
- Thêm giỏ: chỉ sản phẩm hiển thị (`CatalogRepository::visible()`); sản phẩm có biến thể bắt buộc chọn biến thể đang bán thuộc đúng sản phẩm; hết hàng ⇒ lỗi; đòi quá tồn/quá 20 mỗi dòng ⇒ tự cắt về mức tối đa kèm thông báo. Tối đa 50 dòng.
- Dòng giỏ chỉ sửa/xoá được bởi chủ giỏ (404 nếu không phải).
- Trạng thái dòng (`CartLine`): *không còn bán* (nháp/lưu trữ/danh mục ẩn/xoá/biến thể tắt), *không đủ hàng*, *giá đã đổi*. Hai loại đầu là **chặn checkout**.

## Tính tiền (`PriceCalculator`, tất cả bằng VND nguyên)
1. `subtotal` = Σ đơn giá hiện hành × số lượng (chỉ dòng còn bán). Đơn giá = giá biến thể (`ProductVariant::effectivePrice`) hoặc `Product::currentPrice()`.
2. `discount` = mã giảm giá (nếu hợp lệ): phần trăm hoặc cố định, có trần `max_discount`, không vượt `subtotal`. Mã không còn hợp lệ ⇒ bị bỏ qua và báo lý do.
3. `shipping` = 0 nếu `subtotal − discount ≥ 500.000₫`, ngược lại 30.000₫ (`shop.shipping`, chỉnh qua `.env`). Giỏ rỗng ⇒ 0.
4. `total` = `subtotal − discount + shipping`.
5. `tax` (VAT 10%, giá **đã gồm** thuế) = `round(total × 0.1 / 1.1)`. Chỉ để hiển thị/ghi vào đơn, không cộng thêm.

## Mã giảm giá (`CouponService`, admin CRUD tại `/admin/coupons`)
Kiểm tra: đang bật, trong thời gian hiệu lực, còn lượt (`usage_limit`), đạt `min_order_total`, chưa vượt `per_user_limit`. Mã chuẩn hoá về chữ in hoa. `used_count` chỉ đổi bởi hệ thống (không nhận từ form). Xoá mềm; đơn cũ giữ nguyên `coupon_code`.

## Đặt hàng (`PlaceOrder`) — một transaction
Điều kiện vào: đăng nhập, `active`, **email đã xác minh** (`verified`), throttle 10 lần/phút.

1. Khoá giỏ (`lockForUpdate`), tính lại toàn bộ; giỏ rỗng / có dòng bị chặn / mã không hợp lệ ⇒ dừng.
2. So `expected_total` (tổng khách nhìn thấy) với tổng tính lại ⇒ lệch (giá/phí đổi) thì dừng, khách xem lại.
3. Nếu có mã: khoá dòng coupon, kiểm tra lại giới hạn (chống hai người cùng dùng lượt cuối), tăng `used_count`.
4. Tạo `orders` (mã `ORD-YYYYMMDD-XXXXXX`, snapshot địa chỉ/liên hệ), `order_items` (snapshot tên, SKU, thuộc tính, đơn giá, số lượng).
5. Trừ kho qua `InventoryService::sell` (khoá dòng sản phẩm rồi dòng inventory, các dòng theo thứ tự id ⇒ không deadlock, không bán lố). Hết hàng giữa chừng ⇒ toàn bộ transaction rollback (đơn, coupon, các dòng đã trừ).
6. Ghi `coupon_usages`, `order_status_histories` (null → pending), `payments` (COD, `pending`), lưu địa chỉ nếu khách chọn, xoá giỏ.
7. Sau commit: gửi email xác nhận (`OrderPlaced`, queued, `afterCommit`). Lỗi email không huỷ đơn.

Đặt hai lần liên tiếp chỉ tạo một đơn (giỏ đã bị xoá ở lần đầu). Các trường như `grand_total`, `status`, `user_id` gửi kèm form bị bỏ qua.

## Địa chỉ
Chọn địa chỉ đã lưu (chỉ địa chỉ của chính mình, kiểm tra ở validation) hoặc nhập mới (`address[...]`), có thể lưu lại (địa chỉ đầu tiên thành mặc định). Trang quản lý sổ địa chỉ riêng: TODO.

## Đơn hàng phía khách
`/orders` (danh sách của mình), `/orders/{code}` (chi tiết, sản phẩm snapshot, tiến trình, địa chỉ, thanh toán). Người khác xem ⇒ 403 (`OrderPolicy`). Huỷ đơn, workflow trạng thái, admin xử lý đơn: Phase 8.

## Cấu hình (`config/shop.php`)
`cart.*`, `shipping.flat_rate|free_threshold` (`SHOP_SHIPPING_*`), `tax.rate` (`SHOP_VAT_RATE`), `payment_methods` (hiện chỉ `cod`).

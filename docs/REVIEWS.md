# REVIEWS (Phase 9)

## Ai được đánh giá
Chỉ khách có **đơn đã giao** (`delivered`) chứa sản phẩm đó (mua hàng đã xác minh — `ReviewService::purchase()`). Đơn đã huỷ/hoàn hoặc chưa giao không đủ điều kiện. Mỗi khách **một** đánh giá cho mỗi sản phẩm (ràng buộc unique, tính cả đánh giá đã xoá mềm ⇒ không đăng lại sau khi xoá). Khách chưa đăng nhập/chưa mua chỉ thấy lời nhắc.

## Kiểm duyệt
- Đánh giá mới (và đánh giá vừa được sửa) ở trạng thái `pending`; chỉ `approved` mới hiển thị công khai và được tính điểm. Người viết luôn thấy đánh giá của mình kèm trạng thái.
- `status`, `is_verified_purchase`, `user_id`, `product_id`, `order_item_id` **không** mass-assignable: do `ReviewService` đặt (gửi kèm trong request bị bỏ qua).
- Admin `/admin/reviews` (quyền `reviews.moderate`): hàng đợi chờ duyệt lên đầu, lọc theo trạng thái/số sao/từ khoá, duyệt, từ chối, xoá mềm. Mọi thao tác ghi `audit_logs` (`moderate`, `delete`…).
- Sửa đánh giá đã duyệt ⇒ quay về `pending` và điểm sản phẩm được tính lại ngay.

## Điểm trung bình
`products.rating_avg` / `rating_count` được `ReviewService::refreshRating()` tính lại từ các đánh giá **đã duyệt, chưa xoá** sau mỗi lần duyệt/từ chối/sửa/xoá (cột không nằm trong `#[Fillable]`). Trang sản phẩm có tổng quan điểm, biểu đồ phân bố 1–5 sao, danh sách phân trang (6/trang), JSON-LD `aggregateRating`; thẻ sản phẩm hiện sao khi có đánh giá.

## An toàn & riêng tư
- Nội dung là văn bản thuần, luôn escape khi hiển thị (xuống dòng giữ nguyên); tiêu đề ≤ 100, nội dung ≤ 2000 ký tự, số sao 1–5.
- Tên người viết hiển thị rút gọn ("An N." cho "Nguyễn Văn An"), không lộ email.
- Giới hạn tốc độ `review` (10/phút mỗi người dùng); chỉ tác giả sửa/xoá được đánh giá của mình (`ReviewPolicy`).

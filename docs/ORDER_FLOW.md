# ORDER FLOW (đã implement ở Phase 6–8)

## Trạng thái đơn (`orders.status`, enum `OrderStatus`)

```mermaid
stateDiagram-v2
    [*] --> pending
    pending --> confirmed
    pending --> cancelled
    confirmed --> processing
    confirmed --> cancelled
    processing --> shipping
    processing --> cancelled
    shipping --> delivered
    shipping --> cancelled: giao thất bại / hàng về kho
    delivered --> refunded
    cancelled --> [*]
    refunded --> [*]
```

`OrderStatus::allowedTransitions()` là nơi duy nhất định nghĩa chuyển trạng thái hợp lệ. **Mọi** thay đổi đi qua `App\Services\Orders\OrderService::transition()`:

1. Transaction: khoá các dòng `payments` của đơn rồi khoá dòng `orders` (cùng thứ tự với `PaymentService` ⇒ webhook và thao tác của staff trên cùng một đơn không deadlock).
2. Đọc lại trạng thái hiện tại **sau khi khoá**; chuyển không hợp lệ ⇒ lỗi `notice`, không thay đổi gì. Hai người cùng huỷ một đơn: người thứ hai bị từ chối, kho chỉ hoàn một lần.
3. Tác động phụ theo đích đến (bên dưới), ghi `order_status_histories` (from, to, note, người thực hiện — `null` = hệ thống) và `audit_logs` (`status_change`).
4. Sau commit: `OrderStatusChanged` gửi cho khách qua **database (chuông thông báo trong ứng dụng) + email** (queued).

| Đích | Tác động |
|---|---|
| `cancelled` | Hoàn kho (`inventory_transactions` loại `cancel`, cả biến thể; sản phẩm đã xoá mềm vẫn hoàn vào đúng dòng kho); trả lượt coupon (xoá `coupon_usages`, giảm `used_count`); payment chưa thu ⇒ `failed` (không thanh toán tiếp được); ghi `cancelled_at`. Đã thu tiền ⇒ **giữ nguyên `paid`** và đơn hiện cờ "Cần hoàn tiền" cho tới khi staff ghi nhận hoàn tiền. |
| `delivered` | COD tự động được ghi nhận đã thu (`markPaidManually`, người thực hiện = staff đổi trạng thái). |
| `refunded` | Hoàn kho loại `return`; payment đã `paid` ⇒ ghi giao dịch `refund`, payment + `orders.payment_status` = `refunded`. |

## Thanh toán và hoàn tiền
- Xác nhận đã nhận tiền (chuyển khoản, COD thu sớm): `POST /admin/orders/{id}/payment/paid` (`orders.update`), chỉ một lần, không cho đơn đã huỷ/hoàn.
- Hoàn tiền: `POST /admin/orders/{id}/payment/refund` (`orders.refund`) cho khoản `paid`; cổng thanh toán được hoàn tay trên dashboard của cổng rồi ghi nhận ở đây (xem PAYMENT.md).
- Thanh toán online đến **sau khi đơn đã huỷ** (khách trả trễ) vẫn được ghi nhận `paid` ⇒ đơn tự hiện "Cần hoàn tiền" (tab lọc riêng ở danh sách admin).

## Huỷ đơn
- **Khách** (`POST /orders/{code}/cancel`): chỉ chủ đơn, chỉ khi `pending` và **chưa thanh toán** (`unpaid|pending|failed`) — kể cả đơn online đang chờ cổng. Staff không dùng endpoint này (dùng màn admin, cần `orders.cancel`).
- **Staff**: trên trang đơn, chuyển sang "Đã huỷ" (cần `orders.cancel`; chuyển "Đã hoàn tiền" cần `orders.refund`; các bước còn lại cần `orders.update`).
- **Tự động** (`orders:cancel-expired`, chạy hằng giờ): đơn `pending` chưa trả tiền — cổng online sau 120 phút, chuyển khoản sau 72 giờ (`shop.order.*`, chỉnh qua `.env`); COD không hết hạn. Chạy lặp lại an toàn.

## Admin (`/admin/orders`)
Danh sách lọc theo mã/tên/email/SĐT, trạng thái, thanh toán, khoảng ngày, tab "Chờ xác nhận" và "Cần hoàn tiền". Trang chi tiết: sản phẩm (snapshot), tổng tiền, tiến trình (kèm người thực hiện), khách, địa chỉ, thanh toán và các hành động — mỗi hành động ẩn nếu thiếu permission và luôn được kiểm tra lại ở server.

## Checkout (Phase 6)
Xem [CHECKOUT.md](CHECKOUT.md). Mã đơn `ORD-YYYYMMDD-XXXXXX`, snapshot địa chỉ/sản phẩm/giá, kho trừ trong cùng transaction.

## Thông báo trong ứng dụng
`/notifications` (chuông trên header có số chưa đọc): danh sách, đánh dấu đã đọc, đọc tất cả. Liên kết tới đơn được dựng lại từ mã đơn, không lấy URL lưu sẵn. Mỗi người chỉ thấy thông báo của mình.

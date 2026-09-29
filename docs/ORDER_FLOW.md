# ORDER FLOW (đề xuất)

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
    shipping --> cancelled: giao thất bại / hoàn hàng
    delivered --> refunded
    cancelled --> [*]
    refunded --> [*]
```

Chuyển trạng thái hợp lệ được định nghĩa một chỗ (`OrderStatus::allowedTransitions()`); `OrderService::transition()` từ chối chuyển không hợp lệ. Mọi chuyển trạng thái chạy trong transaction, ghi `order_status_histories` (from, to, note, user) và audit log.

## Payment status (`orders.payment_status` phản chiếu `payments`)
`unpaid → paid` · `paid → partially_refunded | refunded` · `unpaid → failed`. COD: `paid` khi giao thành công (delivered).

## Tác động phụ theo trạng thái
| Sự kiện | Hành động |
|---|---|
| Đặt hàng (pending) | Tạo order + items snapshot, trừ tồn (transaction `sale`), ghi coupon_usage, xoá cart, gửi mail xác nhận |
| cancelled | Hoàn tồn (transaction `cancel`), hoàn coupon nếu chưa dùng xong, refund nếu đã thanh toán |
| refunded | Tạo refund `payment_transactions`, hoàn tồn nếu hàng trả về (transaction `return`) |
| delivered | Cho phép review (verified purchase); COD → paid |

## Checkout (Phase 6)
1. Server nạp cart, **tính lại** giá/discount/shipping/tax/total, kiểm tra stock.
2. `DB::transaction`: khoá `inventories` (`lockForUpdate`), kiểm tra lại tồn, tạo order + items, trừ tồn, ghi usage coupon, tạo payment `pending`.
3. Sau commit: dispatch event/notification (queue).
Mã đơn `orders.code` dạng `ORD-YYYYMMDD-XXXXXX` (unique, không đoán được tuần tự).

## Quyền huỷ
Client: chỉ huỷ khi `pending` (và chưa thanh toán online). Staff: theo bảng chuyển trạng thái.

# PAYMENT (đã implement ở Phase 7)

## Kiến trúc
```
Checkout ─▶ PlaceOrder (tạo Payment pending, trong transaction)
        ─▶ PaymentService::initiate(payment) ─▶ PaymentManager::gateway(method) ─▶ PaymentGateway::initiate()
                                                          │ redirect URL / hướng dẫn / không làm gì
Gateway ─▶ webhook (IPN)  /webhooks/payments/{driver}   ┐  verify chữ ký ─▶ WebhookResult
        ─▶ redirect về    /payments/{driver}/return      ┘  ─▶ PaymentService::apply() (idempotent)
Staff   ─▶ PaymentService::markPaidManually()  (COD / chuyển khoản)
```
- `App\Services\Payments\PaymentGateway` (interface): `method`, `isConfigured`, `isOnline`, `initiate`, `handleReturn`, `handleWebhook`, `acknowledge`, `refund`.
- `PaymentManager` map method → driver; `available()` = COD + các gateway **đã cấu hình đủ credential**. Checkout chỉ hiển thị (và chỉ chấp nhận) các method này.
- `PaymentService` là nơi **duy nhất** ghi trạng thái thanh toán. Gateway chỉ xác thực + parse.
- Sản phẩm/tiền: số nguyên VND; VNPay ×100, MoMo và Stripe (VND là zero-decimal) dùng đúng số VND.

## Drivers
| Method | Trạng thái | Cách hoạt động |
|---|---|---|
| `cod` | Hoạt động | Không cần khởi tạo. Staff/shipper xác nhận đã thu tiền (`markPaidManually`). |
| `bank_transfer` | Hoạt động khi có `BANK_TRANSFER_*` | Trang đơn hiển thị ngân hàng, số TK, chủ TK, **số tiền, nội dung = mã đơn**. Staff xác nhận khi nhận tiền. |
| `vnpay` | Sẵn sàng, tắt khi thiếu `VNPAY_TMN_CODE/HASH_SECRET` | Redirect tới trang VNPay (HMAC-SHA512, query sắp xếp). IPN là **GET**. |
| `momo` | Sẵn sàng, tắt khi thiếu `MOMO_*` | `captureWallet` v2 (POST tạo yêu cầu, HMAC-SHA256), IPN + redirect có chữ ký. |
| `stripe` | Sẵn sàng, tắt khi thiếu `STRIPE_SECRET_KEY/WEBHOOK_SECRET` | Checkout Session (hosted). **Chỉ webhook có chữ ký** đổi trạng thái; redirect của trình duyệt không được tin. |

> Chưa thể kiểm thử với cổng thật vì chưa có credential sandbox. Các driver online được test bằng chữ ký tính độc lập + `Http::fake`; cần chạy thử sandbox thật trước khi go-live (xem checklist bên dưới).

## Vòng đời một lần thanh toán
1. `initiate` ghi **trước** một `payment_transactions` loại `charge` (`provider_ref` = `<mã đơn không dấu gạch>T<lần thử>`, chỉ chữ + số) rồi mới gọi gateway ⇒ callback luôn khớp được lần thử tương ứng. Online: payment/`orders.payment_status` = `pending`.
2. Gateway báo kết quả ⇒ `apply()`: khoá dòng attempt + payment; ghi một dòng `webhook` với `idempotency_key` **unique** (sự kiện lặp ⇒ không làm gì); nếu payment đã `paid` thì bỏ qua (không bao giờ hạ cấp); `paid` chỉ được chấp nhận khi **số tiền khớp** (lệch ⇒ ghi `amount_mismatch`, giữ nguyên, log cảnh báo); `failed` ⇒ payment + order = `failed`.
3. Thất bại/hết hạn ⇒ khách bấm "Thử thanh toán lại" (`POST /orders/{code}/pay`, chỉ chủ đơn, chỉ đơn `pending`, chỉ method online, throttle) ⇒ lần thử mới. Callback muộn của lần thử cũ vẫn được áp dụng (tiền đã về).
4. Gateway không kết nối được lúc tạo đơn ⇒ đơn **vẫn được tạo** (kho đã giữ), khách thấy thông báo và nút thanh toán lại. Lỗi được ghi ở `payment_transactions.status = error` + log (không log secret).

## Bảo mật
- Secret chỉ ở `.env` (`config/payment.php` đọc từ env); `.env.example` để trống (riêng thông tin ngân hàng là **dữ liệu mẫu dev**, đổi trước khi go-live). Không log payload/secret; log từ chối webhook chỉ gồm driver, IP, lý do.
- Webhook nằm ngoài nhóm middleware `web` (không session/CSRF), `throttle:120,1`; xác thực **chỉ bằng chữ ký**, kiểm tra trước khi đọc dữ liệu: so sánh `hash_equals`; Stripe kiểm tra timestamp (dung sai 300s) chống replay; MoMo luôn dùng `accessKey` của mình, không lấy từ request.
- Return URL không cần session (chữ ký là xác thực) rồi mới chuyển hướng tới trang đơn (cần đăng nhập).
- Không lưu dữ liệu thẻ. Phản hồi webhook sai chữ ký = 400, tham chiếu lạ = 404.

## Hoàn tiền
`PaymentGateway::refund()` hiện luôn trả `RefundResult::manual()` (hướng dẫn hoàn tiền trên cổng/tiền mặt/chuyển khoản, staff ghi nhận): chưa gọi API hoàn tiền tự động. Luồng hoàn tiền + trạng thái `refunded` gắn với workflow đơn ở Phase 8.

## Checklist trước khi bật cổng thật
- [ ] Điền credential thật vào `.env` production (không commit); kiểm tra `APP_URL` https đúng domain (dùng trong return/IPN URL).
- [ ] Đăng ký IPN/webhook URL: VNPay `GET {APP_URL}/webhooks/payments/vnpay`, MoMo `POST …/momo`, Stripe `POST …/stripe` (sự kiện `checkout.session.completed|expired|async_payment_*`).
- [ ] Chạy 1 giao dịch sandbox cho từng cổng: thành công, thất bại, huỷ, thanh toán lại, IPN lặp.
- [ ] Bank transfer: thay thông tin tài khoản mẫu bằng tài khoản thật.

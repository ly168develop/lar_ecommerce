# PAYMENT (đề xuất kiến trúc)

## Abstraction
```php
interface PaymentGateway
{
    public function method(): PaymentMethod;
    public function initiate(Payment $payment): PaymentResult;      // redirect URL / instructions / immediate
    public function handleCallback(Request $request): PaymentResult; // return URL
    public function handleWebhook(Request $request): WebhookResult;  // server-to-server, verify signature
    public function refund(Payment $payment, int $amount): RefundResult;
}
```
- `PaymentManager` (Laravel Manager pattern) resolve driver theo `PaymentMethod`; đăng ký trong `config/payment.php`.
- Drivers: `CodGateway`, `BankTransferGateway` (hiển thị thông tin chuyển khoản, staff xác nhận thủ công), `VnpayGateway`, `MomoGateway`, `StripeGateway`.
- **Phase 7 chỉ implement COD thật**; Bank Transfer cơ bản; VNPay/MoMo/Stripe chỉ có khung driver + config, chưa hoạt động khi chưa có credential (trả lỗi rõ ràng, không fake).

## Bảo mật
- Credential chỉ ở `.env`/`config/payment.php` đọc từ env; không commit.
- Webhook: route riêng, miễn CSRF, **verify chữ ký** (HMAC/Stripe signature), kiểm tra số tiền + mã đơn khớp DB, xử lý **idempotent** (`payment_transactions.idempotency_key` unique), rate limit, log không chứa secret/thẻ.
- Không lưu dữ liệu thẻ.
- Trạng thái thanh toán chỉ đổi từ webhook/callback đã xác thực hoặc hành động staff có quyền.

## Luồng
`Checkout → tạo Payment(pending) → gateway.initiate → (redirect nếu online) → webhook/callback → PaymentService cập nhật payments + orders.payment_status (transaction) → event PaymentPaid`.

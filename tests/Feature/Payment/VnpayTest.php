<?php

declare(strict_types=1);

namespace Tests\Feature\Payment;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\Payments\GatewayNotConfiguredException;
use App\Models\PaymentTransaction;
use App\Services\Payments\PaymentService;

class VnpayTest extends PaymentTestCase
{
    private const SECRET = 'vnpay-test-secret';

    protected function setUp(): void
    {
        parent::setUp();

        $this->configureVnpay();
    }

    /** Independent re-implementation of VNPay's signing so tests do not just echo the driver. */
    private function callbackQuery(string $reference, int $amount, string $code = '00', array $override = [], string $secret = self::SECRET): string
    {
        $params = [
            'vnp_Amount' => $amount * 100, 'vnp_BankCode' => 'NCB', 'vnp_OrderInfo' => 'Thanh toan', 'vnp_ResponseCode' => $code,
            'vnp_TmnCode' => 'TESTCODE', 'vnp_TransactionNo' => '14123456', 'vnp_TransactionStatus' => $code, 'vnp_TxnRef' => $reference,
            ...$override,
        ];
        ksort($params);
        $query = http_build_query($params, '', '&', PHP_QUERY_RFC1738);

        return $query.'&vnp_SecureHash='.hash_hmac('sha512', $query, $secret);
    }

    public function test_initiate_builds_a_signed_redirect_with_amount_in_minor_units(): void
    {
        $payment = $this->payment(PaymentMethod::Vnpay, 230000);

        $result = app(PaymentService::class)->initiate($payment);

        $url = $result->redirectUrl;
        $this->assertStringStartsWith('https://sandbox.vnpayment.vn/paymentv2/vpcpay.html?', $url);
        parse_str(parse_url($url, PHP_URL_QUERY), $q);
        $reference = $payment->transactions()->value('provider_ref');
        $this->assertSame([23000000, $reference, 'TESTCODE', 'VND'], [(int) $q['vnp_Amount'], $q['vnp_TxnRef'], $q['vnp_TmnCode'], $q['vnp_CurrCode']]);
        $this->assertSame(route('payments.return', 'vnpay'), $q['vnp_ReturnUrl']);

        $hash = $q['vnp_SecureHash'];
        unset($q['vnp_SecureHash']);
        ksort($q);
        $this->assertSame(hash_hmac('sha512', http_build_query($q, '', '&', PHP_QUERY_RFC1738), self::SECRET), $hash);
        $this->assertSame(PaymentStatus::Pending, $payment->order->fresh()->payment_status);
    }

    public function test_reference_is_alphanumeric_and_attempts_increment(): void
    {
        $payment = $this->payment(PaymentMethod::Vnpay);

        $first = $this->attempt($payment);
        $second = $this->attempt($payment);

        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]+T1$/', $first);
        $this->assertStringEndsWith('T2', $second);
    }

    public function test_valid_ipn_marks_the_payment_and_order_paid(): void
    {
        $payment = $this->payment(PaymentMethod::Vnpay, 230000);
        $ref = $this->attempt($payment);

        $this->getJson('/webhooks/payments/vnpay?'.$this->callbackQuery($ref, 230000))->assertOk()->assertJson(['RspCode' => '00']);

        $payment->refresh();
        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame(PaymentStatus::Paid, $payment->order->payment_status);
    }

    public function test_ipn_is_accepted_via_post_query_too_and_ignores_unknown_driver_methods(): void
    {
        $payment = $this->payment(PaymentMethod::Vnpay);
        $ref = $this->attempt($payment);

        $this->post('/webhooks/payments/vnpay?'.$this->callbackQuery($ref, 230000))->assertOk();
        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
    }

    public function test_tampered_or_wrongly_signed_callbacks_change_nothing(): void
    {
        $payment = $this->payment(PaymentMethod::Vnpay, 230000);
        $ref = $this->attempt($payment);

        $tampered = str_replace('vnp_Amount=23000000', 'vnp_Amount=100', $this->callbackQuery($ref, 230000));
        $this->post('/webhooks/payments/vnpay?'.$tampered)->assertStatus(400);
        $this->post('/webhooks/payments/vnpay?'.$this->callbackQuery($ref, 230000, secret: 'attacker-secret'))->assertStatus(400);
        $this->post('/webhooks/payments/vnpay?vnp_TxnRef='.$ref.'&vnp_ResponseCode=00')->assertStatus(400);
        $this->post('/webhooks/payments/vnpay')->assertStatus(400);

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame(0, PaymentTransaction::where('type', 'webhook')->count());
    }

    public function test_replayed_ipn_is_idempotent(): void
    {
        $payment = $this->payment(PaymentMethod::Vnpay, 230000);
        $ref = $this->attempt($payment);
        $query = $this->callbackQuery($ref, 230000);

        $this->post('/webhooks/payments/vnpay?'.$query)->assertOk();
        $paidAt = $payment->fresh()->paid_at;
        $this->travel(5)->minutes();
        $this->post('/webhooks/payments/vnpay?'.$query)->assertOk();

        $this->assertSame(1, PaymentTransaction::where('type', 'webhook')->count());
        $this->assertTrue($paidAt->equalTo($payment->fresh()->paid_at));
    }

    public function test_amount_mismatch_is_never_marked_paid(): void
    {
        $payment = $this->payment(PaymentMethod::Vnpay, 230000);
        $ref = $this->attempt($payment);

        $this->post('/webhooks/payments/vnpay?'.$this->callbackQuery($ref, 100000))->assertOk();

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame('amount_mismatch', PaymentTransaction::where('type', 'webhook')->value('status'));
    }

    public function test_failure_code_marks_failed_and_allows_a_retry_that_can_succeed(): void
    {
        $payment = $this->payment(PaymentMethod::Vnpay, 230000);
        $first = $this->attempt($payment);

        $this->post('/webhooks/payments/vnpay?'.$this->callbackQuery($first, 230000, '24'))->assertOk();
        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertSame(PaymentStatus::Failed, $payment->order->fresh()->payment_status);

        $this->actingAs($this->owner)->get("/orders/{$payment->order->code}")->assertSee('Thử thanh toán lại');
        $this->actingAs($this->owner)->post("/orders/{$payment->order->code}/pay")->assertRedirectContains('sandbox.vnpayment.vn');
        $second = $payment->transactions()->where('type', 'charge')->latest('id')->value('provider_ref');
        $this->assertNotSame($first, $second);

        $this->post('/webhooks/payments/vnpay?'.$this->callbackQuery($second, 230000, '00', ['vnp_TransactionNo' => '999']))->assertOk();
        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
    }

    public function test_a_paid_payment_is_not_downgraded_by_a_later_failure(): void
    {
        $payment = $this->payment(PaymentMethod::Vnpay, 230000);
        $first = $this->attempt($payment);
        $second = $this->attempt($payment);

        $this->post('/webhooks/payments/vnpay?'.$this->callbackQuery($second, 230000))->assertOk();
        $this->post('/webhooks/payments/vnpay?'.$this->callbackQuery($first, 230000, '24', ['vnp_TransactionNo' => '555']))->assertOk();

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
    }

    public function test_unknown_reference_is_404(): void
    {
        $this->post('/webhooks/payments/vnpay?'.$this->callbackQuery('DOESNOTEXIST', 1000))->assertNotFound();
    }

    public function test_signed_browser_return_applies_the_result_and_redirects_to_the_order(): void
    {
        $payment = $this->payment(PaymentMethod::Vnpay, 230000);
        $ref = $this->attempt($payment);

        $this->get('/payments/vnpay/return?'.$this->callbackQuery($ref, 230000))
            ->assertRedirect(route('orders.show', $payment->order))->assertSessionHas('status');

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
    }

    public function test_failed_or_forged_return_shows_an_error(): void
    {
        $payment = $this->payment(PaymentMethod::Vnpay, 230000);
        $ref = $this->attempt($payment);

        $this->get('/payments/vnpay/return?'.$this->callbackQuery($ref, 230000, '24'))->assertRedirect()->assertSessionHasErrors('notice');
        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);

        $forged = $this->payment(PaymentMethod::Vnpay, 230000);
        $forgedRef = $this->attempt($forged);
        $this->get('/payments/vnpay/return?'.$this->callbackQuery($forgedRef, 230000, secret: 'nope'))
            ->assertRedirect(route('orders.index'))->assertSessionHasErrors('notice');
        $this->assertSame(PaymentStatus::Pending, $forged->fresh()->status);
    }

    public function test_unconfigured_gateway_cannot_start_or_accept_callbacks(): void
    {
        config(['payment.vnpay.hash_secret' => null]);
        $payment = $this->payment(PaymentMethod::Vnpay);

        $this->post('/webhooks/payments/vnpay?vnp_TxnRef=X&vnp_SecureHash=abc')->assertStatus(400);
        $this->assertThrows(
            fn () => app(PaymentService::class)->initiate($payment),
            GatewayNotConfiguredException::class,
        );
    }

    public function test_only_the_owner_can_retry_payment(): void
    {
        $payment = $this->payment(PaymentMethod::Vnpay);

        $this->actingAs($this->customer())->post("/orders/{$payment->order->code}/pay")->assertForbidden();
    }
}

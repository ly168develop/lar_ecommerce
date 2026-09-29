<?php

declare(strict_types=1);

namespace Tests\Feature\Payment;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

class MomoTest extends PaymentTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->configureMomo();
    }

    private function ipn(string $reference, int $amount, int $resultCode = 0, array $override = [], string $secret = 'momo-secret'): array
    {
        $data = [
            'partnerCode' => 'MOMOTEST', 'orderId' => $reference, 'requestId' => $reference, 'amount' => $amount, 'orderInfo' => 'Thanh toan',
            'orderType' => 'momo_wallet', 'transId' => 2820001, 'resultCode' => $resultCode, 'message' => 'Successful.', 'payType' => 'qr',
            'responseTime' => 1790000000000, 'extraData' => '', ...$override,
        ];
        $raw = 'accessKey=momo-access&amount='.$data['amount'].'&extraData='.$data['extraData'].'&message='.$data['message']
            .'&orderId='.$data['orderId'].'&orderInfo='.$data['orderInfo'].'&orderType='.$data['orderType'].'&partnerCode='.$data['partnerCode']
            .'&payType='.$data['payType'].'&requestId='.$data['requestId'].'&responseTime='.$data['responseTime']
            .'&resultCode='.$data['resultCode'].'&transId='.$data['transId'];

        return $data + ['signature' => hash_hmac('sha256', $raw, $secret)];
    }

    public function test_initiate_posts_a_signed_request_and_redirects_to_pay_url(): void
    {
        Http::fake(['momo.test/*' => Http::response(['resultCode' => 0, 'payUrl' => 'https://test-payment.momo.vn/pay/abc'])]);
        $payment = $this->payment(PaymentMethod::Momo, 230000);
        $this->actingAs($this->owner)->post('/orders/'.$payment->order->code.'/pay')->assertRedirect('https://test-payment.momo.vn/pay/abc');

        Http::assertSent(function (Request $request) use ($payment) {
            $b = $request->data();
            $raw = 'accessKey=momo-access&amount=230000&extraData=&ipnUrl='.route('webhooks.payments', 'momo').'&orderId='.$b['orderId']
                .'&orderInfo='.$b['orderInfo'].'&partnerCode=MOMOTEST&redirectUrl='.route('payments.return', 'momo').'&requestId='.$b['requestId'].'&requestType=captureWallet';

            return $request->url() === 'https://momo.test/create'
                && $b['amount'] === 230000 && str_contains($b['orderInfo'], $payment->order->code)
                && hash_equals(hash_hmac('sha256', $raw, 'momo-secret'), $b['signature']);
        });
    }

    public function test_gateway_errors_leave_the_order_and_show_a_notice(): void
    {
        Http::fake(['momo.test/*' => Http::response(['resultCode' => 1001, 'message' => 'no'], 200)]);
        $payment = $this->payment(PaymentMethod::Momo);

        $this->actingAs($this->owner)->post("/orders/{$payment->order->code}/pay")->assertSessionHasErrors('notice');

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame('error', $payment->transactions()->latest('id')->value('status'));
    }

    public function test_network_failure_is_handled(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));
        $payment = $this->payment(PaymentMethod::Momo);

        $this->actingAs($this->owner)->post("/orders/{$payment->order->code}/pay")->assertSessionHasErrors('notice');
    }

    public function test_valid_ipn_marks_paid_and_replies_204(): void
    {
        Http::fake(['momo.test/*' => Http::response(['resultCode' => 0, 'payUrl' => 'https://pay'])]);
        $payment = $this->payment(PaymentMethod::Momo, 230000);
        $ref = $this->attempt($payment);

        $this->postJson('/webhooks/payments/momo', $this->ipn($ref, 230000))->assertNoContent();

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
    }

    public function test_forged_ipn_and_forged_access_key_are_rejected(): void
    {
        Http::fake(['momo.test/*' => Http::response(['resultCode' => 0, 'payUrl' => 'https://pay'])]);
        $payment = $this->payment(PaymentMethod::Momo, 230000);
        $ref = $this->attempt($payment);

        $this->postJson('/webhooks/payments/momo', $this->ipn($ref, 230000, secret: 'wrong'))->assertStatus(400);
        $tampered = $this->ipn($ref, 230000);
        $tampered['amount'] = 1;
        $this->postJson('/webhooks/payments/momo', $tampered)->assertStatus(400);
        // Supplying an accessKey ourselves must not influence verification.
        $withKey = $this->ipn($ref, 230000, secret: 'wrong') + ['accessKey' => 'attacker'];
        $this->postJson('/webhooks/payments/momo', $withKey)->assertStatus(400);

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }

    public function test_failed_result_code_and_replay(): void
    {
        Http::fake(['momo.test/*' => Http::response(['resultCode' => 0, 'payUrl' => 'https://pay'])]);
        $payment = $this->payment(PaymentMethod::Momo, 230000);
        $ref = $this->attempt($payment);

        $failed = $this->ipn($ref, 230000, 1006, ['message' => 'Denied.']);
        $this->postJson('/webhooks/payments/momo', $failed)->assertNoContent();
        $this->postJson('/webhooks/payments/momo', $failed)->assertNoContent();

        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertSame(1, $payment->transactions()->where('type', 'webhook')->count());
    }

    public function test_signed_return_redirect(): void
    {
        Http::fake(['momo.test/*' => Http::response(['resultCode' => 0, 'payUrl' => 'https://pay'])]);
        $payment = $this->payment(PaymentMethod::Momo, 230000);
        $ref = $this->attempt($payment);

        $this->get('/payments/momo/return?'.http_build_query($this->ipn($ref, 230000)))->assertRedirect(route('orders.show', $payment->order));

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
    }
}

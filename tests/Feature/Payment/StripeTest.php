<?php

declare(strict_types=1);

namespace Tests\Feature\Payment;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

class StripeTest extends PaymentTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->configureStripe();
    }

    /** @return array{0: string, 1: array<string, string>} raw body and headers */
    private function event(string $type, string $reference, int $amount, string $paymentStatus = 'paid', string $id = 'evt_1', ?int $timestamp = null, string $secret = 'whsec_test'): array
    {
        $body = json_encode([
            'id' => $id, 'type' => $type,
            'data' => ['object' => ['id' => 'cs_test_1', 'client_reference_id' => $reference, 'amount_total' => $amount, 'payment_status' => $paymentStatus, 'payment_intent' => 'pi_1']],
        ]);
        $t = $timestamp ?? time();

        return [$body, ['Stripe-Signature' => "t={$t},v1=".hash_hmac('sha256', "{$t}.{$body}", $secret), 'Content-Type' => 'application/json']];
    }

    private function deliver(string $body, array $headers)
    {
        return $this->call('POST', '/webhooks/payments/stripe', [], [], [], $this->transformHeaders($headers), $body);
    }

    private function transformHeaders(array $headers): array
    {
        $server = [];
        foreach ($headers as $k => $v) {
            $server['HTTP_'.strtoupper(str_replace('-', '_', $k))] = $v;
        }
        $server['CONTENT_TYPE'] = 'application/json';

        return $server;
    }

    public function test_initiate_creates_a_checkout_session_and_redirects(): void
    {
        Http::fake(['stripe.test/*' => Http::response(['id' => 'cs_test_1', 'url' => 'https://checkout.stripe.com/c/pay/cs_test_1'])]);
        $payment = $this->payment(PaymentMethod::Stripe, 230000);

        $this->actingAs($this->owner)->post("/orders/{$payment->order->code}/pay")->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_1');

        Http::assertSent(function (Request $request) use ($payment) {
            $reference = $payment->transactions()->value('provider_ref');

            return $request->url() === 'https://stripe.test/v1/checkout/sessions'
                && $request->hasHeader('Authorization', 'Bearer sk_test_123')
                && $request['client_reference_id'] === $reference
                && $request['mode'] === 'payment'
                && $request['line_items'][0]['price_data']['unit_amount'] === 230000
                && $request['line_items'][0]['price_data']['currency'] === 'vnd'
                && $request['success_url'] === route('orders.show', $payment->order);
        });
    }

    public function test_api_failure_is_reported_and_recorded(): void
    {
        Http::fake(['stripe.test/*' => Http::response(['error' => ['message' => 'bad']], 400)]);
        $payment = $this->payment(PaymentMethod::Stripe);

        $this->actingAs($this->owner)->post("/orders/{$payment->order->code}/pay")->assertSessionHasErrors('notice');
        $this->assertSame('error', $payment->transactions()->latest('id')->value('status'));
    }

    public function test_completed_paid_session_marks_the_payment_paid(): void
    {
        Http::fake(['stripe.test/*' => Http::response(['id' => 'cs', 'url' => 'https://x'])]);
        $payment = $this->payment(PaymentMethod::Stripe, 230000);
        $ref = $this->attempt($payment);
        [$body, $headers] = $this->event('checkout.session.completed', $ref, 230000);

        $this->deliver($body, $headers)->assertOk()->assertJson(['received' => true]);

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertSame(PaymentStatus::Paid, $payment->order->fresh()->payment_status);
    }

    public function test_bad_missing_stale_or_malformed_signatures_are_rejected(): void
    {
        Http::fake(['stripe.test/*' => Http::response(['id' => 'cs', 'url' => 'https://x'])]);
        $payment = $this->payment(PaymentMethod::Stripe, 230000);
        $ref = $this->attempt($payment);

        [$body, $headers] = $this->event('checkout.session.completed', $ref, 230000, secret: 'whsec_wrong');
        $this->deliver($body, $headers)->assertStatus(400);

        [$body] = $this->event('checkout.session.completed', $ref, 230000);
        $this->deliver($body, [])->assertStatus(400);
        $this->deliver($body, ['Stripe-Signature' => 'garbage'])->assertStatus(400);

        [$body, $headers] = $this->event('checkout.session.completed', $ref, 230000, timestamp: time() - 3600);
        $this->deliver($body, $headers)->assertStatus(400);

        // Body altered after signing.
        [$body, $headers] = $this->event('checkout.session.completed', $ref, 230000);
        $this->deliver(str_replace('230000', '1', $body), $headers)->assertStatus(400);

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }

    public function test_duplicate_event_is_idempotent(): void
    {
        Http::fake(['stripe.test/*' => Http::response(['id' => 'cs', 'url' => 'https://x'])]);
        $payment = $this->payment(PaymentMethod::Stripe, 230000);
        $ref = $this->attempt($payment);
        [$body, $headers] = $this->event('checkout.session.completed', $ref, 230000, id: 'evt_dup');

        $this->deliver($body, $headers)->assertOk();
        $this->deliver($body, $headers)->assertOk();

        $this->assertSame(1, $payment->transactions()->where('type', 'webhook')->count());
    }

    public function test_unpaid_completion_and_unrelated_events_do_not_mark_paid(): void
    {
        Http::fake(['stripe.test/*' => Http::response(['id' => 'cs', 'url' => 'https://x'])]);
        $payment = $this->payment(PaymentMethod::Stripe, 230000);
        $ref = $this->attempt($payment);

        [$body, $headers] = $this->event('checkout.session.completed', $ref, 230000, 'unpaid', 'evt_a');
        $this->deliver($body, $headers)->assertOk();
        [$body, $headers] = $this->event('customer.created', $ref, 230000, 'paid', 'evt_b');
        $this->deliver($body, $headers)->assertOk();

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }

    public function test_expired_session_marks_failed(): void
    {
        Http::fake(['stripe.test/*' => Http::response(['id' => 'cs', 'url' => 'https://x'])]);
        $payment = $this->payment(PaymentMethod::Stripe, 230000);
        $ref = $this->attempt($payment);
        [$body, $headers] = $this->event('checkout.session.expired', $ref, 230000, 'unpaid', 'evt_exp');

        $this->deliver($body, $headers)->assertOk();

        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
    }

    public function test_amount_mismatch_is_never_marked_paid(): void
    {
        Http::fake(['stripe.test/*' => Http::response(['id' => 'cs', 'url' => 'https://x'])]);
        $payment = $this->payment(PaymentMethod::Stripe, 230000);
        $ref = $this->attempt($payment);
        [$body, $headers] = $this->event('checkout.session.completed', $ref, 5000, 'paid', 'evt_low');

        $this->deliver($body, $headers)->assertOk();

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }

    public function test_the_browser_return_is_not_trusted_for_stripe(): void
    {
        $this->get('/payments/stripe/return?payment_status=paid')->assertRedirect(route('orders.index'));
    }

    public function test_disabled_gateway_rejects_webhooks(): void
    {
        config(['payment.stripe.webhook_secret' => null]);

        $this->deliver('{}', ['Stripe-Signature' => 't='.time().',v1=abc'])->assertStatus(400);
    }
}

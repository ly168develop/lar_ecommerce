<?php

declare(strict_types=1);

namespace Tests\Feature\Payment;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\Payments\PaymentService;
use Illuminate\Support\Str;
use Tests\Feature\Shop\ShopTestCase;

abstract class PaymentTestCase extends ShopTestCase
{
    protected User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        // Deterministic gateway configuration regardless of the developer's .env.
        config([
            'payment.bank_transfer' => ['bank_name' => null, 'account_number' => null, 'account_holder' => null, 'branch' => null],
            'payment.vnpay' => ['tmn_code' => null, 'hash_secret' => null, 'url' => 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html'],
            'payment.momo' => ['partner_code' => null, 'access_key' => null, 'secret_key' => null, 'endpoint' => 'https://momo.test/create'],
            'payment.stripe' => ['secret_key' => null, 'webhook_secret' => null, 'api_base' => 'https://stripe.test', 'webhook_tolerance' => 300],
        ]);

        $this->owner = $this->customer();
    }

    protected function payment(PaymentMethod $method, int $amount = 230000): Payment
    {
        $order = Order::create([
            'code' => 'ORD-20260929-'.strtoupper(Str::random(6)), 'user_id' => $this->owner->id,
            'subtotal' => $amount, 'grand_total' => $amount, 'shipping_address' => ['city' => 'HCM'],
            'customer_name' => 'A', 'customer_email' => 'a@example.com', 'customer_phone' => '0900000000',
        ]);

        return Payment::create(['order_id' => $order->id, 'method' => $method, 'status' => PaymentStatus::Pending, 'amount' => $amount, 'currency' => 'VND']);
    }

    /** Initiate an attempt and return the gateway reference that was generated. */
    protected function attempt(Payment $payment): string
    {
        app(PaymentService::class)->initiate($payment);

        return $payment->transactions()->where('type', 'charge')->latest('id')->value('provider_ref');
    }

    protected function configureVnpay(): void
    {
        config(['payment.vnpay.tmn_code' => 'TESTCODE', 'payment.vnpay.hash_secret' => 'vnpay-test-secret']);
    }

    protected function configureMomo(): void
    {
        config(['payment.momo.partner_code' => 'MOMOTEST', 'payment.momo.access_key' => 'momo-access', 'payment.momo.secret_key' => 'momo-secret']);
    }

    protected function configureStripe(): void
    {
        config(['payment.stripe.secret_key' => 'sk_test_123', 'payment.stripe.webhook_secret' => 'whsec_test']);
    }

    protected function configureBank(): void
    {
        config(['payment.bank_transfer.bank_name' => 'Vietcombank', 'payment.bank_transfer.account_number' => '0123456789', 'payment.bank_transfer.account_holder' => 'CONG TY ABC']);
    }
}

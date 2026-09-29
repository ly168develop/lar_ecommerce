<?php

declare(strict_types=1);

namespace Tests\Feature\Payment;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\Payments\PaymentManager;
use App\Services\Payments\PaymentService;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

class OfflineMethodsTest extends PaymentTestCase
{
    public function test_only_cod_is_available_without_credentials(): void
    {
        $this->assertSame([PaymentMethod::Cod], app(PaymentManager::class)->available());
    }

    public function test_methods_appear_when_their_gateway_is_configured(): void
    {
        $this->configureBank();
        $this->configureVnpay();
        $this->configureMomo();
        $this->configureStripe();

        $this->assertEqualsCanonicalizing(PaymentMethod::cases(), app(PaymentManager::class)->available());
    }

    public function test_partial_credentials_do_not_enable_a_gateway(): void
    {
        config(['payment.vnpay.tmn_code' => 'ONLYCODE', 'payment.stripe.secret_key' => 'sk_only']);

        $this->assertSame([PaymentMethod::Cod], app(PaymentManager::class)->available());
    }

    public function test_cod_checkout_creates_a_pending_payment_and_no_redirect_away(): void
    {
        $product = $this->product(100000, 5);
        $this->actingAs($this->owner)->post('/cart/items', ['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($this->owner)->post('/checkout', $this->checkoutPayload(130000))->assertRedirect(route('orders.show', Order::firstOrFail()));

        $payment = Payment::firstOrFail();
        $this->assertSame([PaymentMethod::Cod, PaymentStatus::Pending], [$payment->method, $payment->status]);
        $this->assertSame(PaymentStatus::Unpaid, Order::firstOrFail()->payment_status);
        $this->assertSame(1, $payment->transactions()->count());
    }

    public function test_bank_transfer_checkout_shows_instructions_with_order_code_and_amount(): void
    {
        $this->configureBank();
        $product = $this->product(100000, 5);
        $this->actingAs($this->owner)->post('/cart/items', ['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($this->owner)->post('/checkout', $this->checkoutPayload(130000, ['payment_method' => 'bank_transfer']))->assertSessionHasNoErrors();

        $order = Order::firstOrFail();
        $this->actingAs($this->owner)->get("/orders/{$order->code}")->assertOk()
            ->assertSee('Hướng dẫn chuyển khoản')->assertSee('Vietcombank')->assertSee('0123456789')
            ->assertSee('130.000 ₫')->assertSee($order->code);
    }

    public function test_bank_transfer_cannot_be_chosen_when_not_configured(): void
    {
        $product = $this->product(100000, 5);
        $this->actingAs($this->owner)->post('/cart/items', ['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($this->owner)->post('/checkout', $this->checkoutPayload(130000, ['payment_method' => 'bank_transfer']))
            ->assertSessionHasErrors('payment_method');
        $this->assertSame(0, Order::count());
    }

    public function test_checkout_page_lists_only_available_methods(): void
    {
        $this->configureBank();
        $product = $this->product(100000, 5);
        $this->actingAs($this->owner)->post('/cart/items', ['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($this->owner)->get('/checkout')->assertOk()
            ->assertSee('Thanh toán khi nhận hàng')->assertSee('Chuyển khoản ngân hàng')->assertDontSee('VNPay')->assertDontSee('Stripe');
    }

    public function test_staff_can_confirm_cod_or_transfer_once_and_it_is_audited(): void
    {
        $payment = $this->payment(PaymentMethod::BankTransfer);
        $staff = User::factory()->create();

        $paid = app(PaymentService::class)->markPaidManually($payment, $staff, 'Đã nhận tiền VCB');

        $this->assertSame(PaymentStatus::Paid, $paid->status);
        $this->assertNotNull($paid->paid_at);
        $this->assertSame(PaymentStatus::Paid, $payment->order->fresh()->payment_status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'payment_paid', 'entity_id' => $payment->id]);

        $this->expectException(ValidationException::class);
        app(PaymentService::class)->markPaidManually($payment, $staff);
    }

    public function test_offline_gateways_have_no_webhook_or_online_retry(): void
    {
        $this->post('/webhooks/payments/cod')->assertNotFound();
        $this->post('/webhooks/payments/bank_transfer')->assertNotFound();
        $this->post('/webhooks/payments/unknown')->assertNotFound();

        $payment = $this->payment(PaymentMethod::Cod);
        $this->actingAs($this->owner)->post("/orders/{$payment->order->code}/pay")->assertSessionHasErrors('notice');
    }

    public function test_webhook_route_is_stateless_and_throttled(): void
    {
        $middleware = Route::getRoutes()->getByName('webhooks.payments')->gatherMiddleware();

        $this->assertNotContains('web', $middleware);
        $this->assertContains('throttle:webhooks', $middleware);
        $this->assertSame(0, count(array_filter($middleware, fn ($m) => is_string($m) && str_contains($m, 'Session'))));
    }
}

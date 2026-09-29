<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Carbon;

class AdminOrderTest extends OrderTestCase
{
    private function staffWith(array $permissions): User
    {
        $role = Role::create(['name' => 'Custom '.uniqid(), 'slug' => 'custom-'.uniqid()]);
        $role->permissions()->sync(Permission::whereIn('slug', ['admin.access', 'dashboard.view', ...$permissions])->pluck('id'));
        $user = User::factory()->create();
        $user->roles()->sync([$role->id]);

        return $user;
    }

    public function test_access_control(): void
    {
        $order = $this->placeOrder();
        auth()->logout();
        $this->flushSession();

        $this->get('/admin/orders')->assertRedirect(route('login'));
        $this->actingAs($this->owner)->get('/admin/orders')->assertForbidden();
        $this->actingAs($this->owner)->get("/admin/orders/{$order->id}")->assertForbidden();
        $this->actingAs($this->manager)->get('/admin/orders')->assertOk()->assertSee($order->code);
        $this->actingAs($this->manager)->get("/admin/orders/{$order->id}")->assertOk()->assertSee($order->code)->assertSee('1 Lê Lợi');
    }

    public function test_filters(): void
    {
        $a = $this->placeOrder();
        $b = $this->placeOrder(product: $this->product(50000, 10), method: 'bank_transfer', extra: ['customer_name' => 'Trần Thị Bích', 'customer_phone' => '0988777666']);
        $this->app['auth']->forgetGuards();
        Order::whereKey($a->id)->update(['placed_at' => Carbon::parse('2026-01-15 10:00'), 'status' => 'confirmed']);

        $this->actingAs($this->manager)->get('/admin/orders?q='.$b->code)->assertSee($b->code)->assertDontSee($a->code);
        $this->actingAs($this->manager)->get('/admin/orders?q=0988777666')->assertSee($b->code)->assertDontSee($a->code);
        $this->actingAs($this->manager)->get('/admin/orders?q=Bích')->assertSee($b->code)->assertDontSee($a->code);
        $this->actingAs($this->manager)->get('/admin/orders?status=confirmed')->assertSee($a->code)->assertDontSee($b->code);
        $this->actingAs($this->manager)->get('/admin/orders?from=2026-01-01&to=2026-01-31')->assertSee($a->code)->assertDontSee($b->code);
        $this->actingAs($this->manager)->get('/admin/orders?payment_status=paid')->assertDontSee($a->code)->assertDontSee($b->code);
        $this->actingAs($this->manager)->get('/admin/orders?status=bogus')->assertSessionHasErrors('status');
        $this->actingAs($this->manager)->get('/admin/orders?from=2026-02-01&to=2026-01-01')->assertSessionHasErrors('to');
    }

    public function test_needs_refund_filter(): void
    {
        $paid = $this->placeOrder(method: 'bank_transfer');
        $plain = $this->placeOrder();
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->manager)->post("/admin/orders/{$paid->id}/payment/paid")->assertSessionHasNoErrors();
        $this->actingAs($this->manager)->post("/admin/orders/{$paid->id}/status", ['status' => 'cancelled']);

        $this->actingAs($this->manager)->get('/admin/orders?needs_refund=1')->assertSee($paid->code)->assertDontSee($plain->code)->assertSee('Cần hoàn tiền');
    }

    public function test_manager_moves_an_order_through_the_lifecycle(): void
    {
        $order = $this->placeOrder();

        foreach (['confirmed', 'processing', 'shipping', 'delivered'] as $status) {
            $this->actingAs($this->manager)->post("/admin/orders/{$order->id}/status", ['status' => $status, 'note' => "note {$status}"])
                ->assertSessionHasNoErrors();
        }

        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
        $this->actingAs($this->manager)->get("/admin/orders/{$order->id}")->assertSee('note shipping')->assertSee('Đã giao')
            ->assertSee('Cập nhật trạng thái'); // a delivered order can still be refunded

        $this->actingAs($this->manager)->post("/admin/orders/{$order->id}/status", ['status' => 'refunded'])->assertSessionHasNoErrors();
        $this->actingAs($this->manager)->get("/admin/orders/{$order->id}")->assertSee('Đơn đã ở trạng thái cuối', false)->assertDontSee('Cập nhật trạng thái');
    }

    public function test_invalid_transition_and_bad_input_are_rejected(): void
    {
        $order = $this->placeOrder();

        $this->actingAs($this->manager)->post("/admin/orders/{$order->id}/status", ['status' => 'delivered'])->assertSessionHasErrors('notice');
        $this->actingAs($this->manager)->post("/admin/orders/{$order->id}/status", ['status' => 'nope'])->assertSessionHasErrors('status');
        $this->actingAs($this->manager)->post("/admin/orders/{$order->id}/status", [])->assertSessionHasErrors('status');
        $this->actingAs($this->manager)->post("/admin/orders/{$order->id}/status", ['status' => 'confirmed', 'note' => str_repeat('x', 256)])->assertSessionHasErrors('note');
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_each_action_needs_its_own_permission(): void
    {
        $order = $this->placeOrder();
        $updateOnly = $this->staffWith(['orders.view', 'orders.update']);
        $viewOnly = $this->staffWith(['orders.view']);

        $this->actingAs($viewOnly)->post("/admin/orders/{$order->id}/status", ['status' => 'confirmed'])->assertForbidden();
        $this->actingAs($viewOnly)->post("/admin/orders/{$order->id}/payment/paid")->assertForbidden();
        $this->actingAs($viewOnly)->get("/admin/orders/{$order->id}")->assertOk()->assertDontSee('Xử lý đơn hàng');

        $this->actingAs($updateOnly)->post("/admin/orders/{$order->id}/status", ['status' => 'cancelled'])->assertForbidden();
        $this->actingAs($updateOnly)->post("/admin/orders/{$order->id}/status", ['status' => 'confirmed'])->assertSessionHasNoErrors();
        $this->actingAs($updateOnly)->post("/admin/orders/{$order->id}/payment/refund")->assertForbidden();
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
    }

    public function test_mark_paid_once_and_only_for_live_orders(): void
    {
        $order = $this->placeOrder(method: 'bank_transfer');

        $this->actingAs($this->manager)->post("/admin/orders/{$order->id}/payment/paid", ['note' => 'CK VCB'])->assertSessionHasNoErrors();
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
        $this->actingAs($this->manager)->post("/admin/orders/{$order->id}/payment/paid")->assertSessionHasErrors('notice');

        $cancelled = $this->placeOrder(method: 'bank_transfer');
        $this->actingAs($this->manager)->post("/admin/orders/{$cancelled->id}/status", ['status' => 'cancelled']);
        $this->actingAs($this->manager)->post("/admin/orders/{$cancelled->id}/payment/paid")->assertSessionHasErrors('notice');
    }

    public function test_refund_flow_from_the_admin_screen(): void
    {
        $order = $this->placeOrder(method: 'bank_transfer');
        $this->actingAs($this->manager)->post("/admin/orders/{$order->id}/payment/refund")->assertSessionHasErrors('notice');

        $this->actingAs($this->manager)->post("/admin/orders/{$order->id}/payment/paid");
        $this->actingAs($this->manager)->post("/admin/orders/{$order->id}/status", ['status' => 'cancelled']);
        $this->actingAs($this->manager)->get("/admin/orders/{$order->id}")->assertSee('Ghi nhận đã hoàn tiền');

        $this->actingAs($this->manager)->post("/admin/orders/{$order->id}/payment/refund", ['note' => 'CK lại 14:30'])->assertSessionHasNoErrors();

        $this->assertSame(PaymentStatus::Refunded, $order->fresh()->payment_status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'payment_refund', 'user_id' => $this->manager->id]);
    }

    public function test_show_page_renders_snapshot_details(): void
    {
        $order = $this->placeOrder(product: $this->product(100000, 10, ['name' => 'Ghế xoay']), qty: 2);

        $this->actingAs($this->admin)->get("/admin/orders/{$order->id}")->assertOk()
            ->assertSee('Ghế xoay')->assertSee('230.000 ₫')->assertSee('Thanh toán khi nhận hàng')->assertSee($this->owner->email)
            ->assertSee('Khách đặt hàng');
    }

    public function test_sidebar_and_dashboard_link_to_orders(): void
    {
        $this->actingAs($this->manager)->get('/admin')->assertOk()->assertSee(route('admin.orders.index'));
    }
}

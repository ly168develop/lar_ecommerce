<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use App\Services\DashboardService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolePermissionSeeder::class, UserSeeder::class]);
    }

    private function order(int $total, OrderStatus $status, PaymentStatus $payment): Order
    {
        $client = User::where('email', 'client@example.com')->firstOrFail();

        return Order::create([
            'code' => 'ORD-'.uniqid(), 'user_id' => $client->id, 'status' => $status, 'payment_status' => $payment,
            'subtotal' => $total, 'grand_total' => $total, 'shipping_address' => ['city' => 'HCM'],
            'customer_name' => 'A', 'customer_email' => 'a@example.com', 'customer_phone' => '0900000000',
        ]);
    }

    public function test_dashboard_renders_empty_states(): void
    {
        $this->actingAs(User::where('email', 'admin@example.com')->firstOrFail())
            ->get('/admin')->assertOk()->assertSee('Chưa có đơn hàng')->assertSee('Doanh thu');
    }

    public function test_revenue_counts_only_paid_and_not_cancelled_or_refunded_orders(): void
    {
        $this->order(100000, OrderStatus::Delivered, PaymentStatus::Paid);
        $this->order(50000, OrderStatus::Confirmed, PaymentStatus::Paid);
        $this->order(70000, OrderStatus::Pending, PaymentStatus::Unpaid);
        $this->order(90000, OrderStatus::Cancelled, PaymentStatus::Paid);
        $this->order(30000, OrderStatus::Refunded, PaymentStatus::Refunded);

        $stats = app(DashboardService::class)->stats();

        $this->assertSame(150000, $stats['revenue']);
        $this->assertSame(5, $stats['orders']);
        $this->assertSame(1, $stats['pending_orders']);
        $this->assertSame(1, $stats['customers']);
    }

    public function test_dashboard_lists_recent_orders(): void
    {
        $order = $this->order(120000, OrderStatus::Pending, PaymentStatus::Unpaid);

        $this->actingAs(User::where('email', 'manager@example.com')->firstOrFail())
            ->get('/admin')->assertOk()->assertSee($order->code)->assertSee('120.000 ₫');
    }

    public function test_sidebar_only_shows_permitted_items(): void
    {
        $this->actingAs(User::where('email', 'manager@example.com')->firstOrFail())
            ->get('/admin')->assertOk()->assertSee('Người dùng')
            ->assertDontSee('Vai trò &amp; quyền', false)->assertDontSee('Nhật ký hoạt động');

        $this->actingAs(User::where('email', 'admin@example.com')->firstOrFail())
            ->get('/admin')->assertSee('Nhật ký hoạt động');
    }
}

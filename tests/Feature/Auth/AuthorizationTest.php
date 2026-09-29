<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Address;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolePermissionSeeder::class, UserSeeder::class]);
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function order(User $owner, array $attributes = []): Order
    {
        return Order::create([
            'code' => 'ORD-'.uniqid(),
            'user_id' => $owner->id,
            'subtotal' => 100000,
            'grand_total' => 100000,
            'shipping_address' => ['city' => 'HCM'],
            'customer_name' => $owner->name,
            'customer_email' => $owner->email,
            'customer_phone' => '0900000000',
            ...$attributes,
        ]);
    }

    public function test_guest_is_redirected_from_admin(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_client_cannot_access_admin(): void
    {
        $this->actingAs($this->user('client@example.com'))->get('/admin')->assertForbidden();
    }

    public function test_manager_and_admin_can_access_admin(): void
    {
        $this->actingAs($this->user('manager@example.com'))->get('/admin')->assertOk();
        $this->actingAs($this->user('admin@example.com'))->get('/admin')->assertOk();
    }

    public function test_blocked_staff_is_denied_by_gate(): void
    {
        $manager = $this->user('manager@example.com');
        $manager->update(['status' => 'blocked']);

        $this->assertFalse(Gate::forUser($manager)->allows('admin.access'));
    }

    public function test_permission_slugs_work_as_gate_abilities(): void
    {
        $manager = $this->user('manager@example.com');

        $this->assertTrue(Gate::forUser($manager)->allows('orders.update'));
        $this->assertFalse(Gate::forUser($manager)->allows('roles.manage'));
        $this->assertTrue(Gate::forUser($this->user('admin@example.com'))->allows('roles.manage'));
    }

    public function test_client_can_only_view_own_orders(): void
    {
        $client = $this->user('client@example.com');
        $own = $this->order($client);
        $others = $this->order($this->user('manager@example.com'));

        $this->assertTrue($client->can('view', $own));
        $this->assertFalse($client->can('view', $others));
    }

    public function test_staff_can_view_any_order_via_permission(): void
    {
        $order = $this->order($this->user('client@example.com'));

        $this->assertTrue(Gate::forUser($this->user('manager@example.com'))->allows('orders.view'));
        $this->assertTrue($this->user('admin@example.com')->can('view', $order));
    }

    public function test_client_can_cancel_only_pending_unpaid_own_order(): void
    {
        $client = $this->user('client@example.com');

        $this->assertTrue($client->can('cancel', $this->order($client)));
        $this->assertFalse($client->can('cancel', $this->order($client, ['status' => OrderStatus::Shipping])));
        $this->assertFalse($client->can('cancel', $this->order($client, ['payment_status' => PaymentStatus::Paid])));
        $this->assertFalse($client->can('cancel', $this->order($this->user('manager@example.com'))));
    }

    public function test_addresses_are_owner_only(): void
    {
        $client = $this->user('client@example.com');
        $address = Address::create([
            'user_id' => $client->id, 'recipient_name' => 'A', 'phone' => '0900000000', 'line1' => 'x', 'city' => 'HCM',
        ]);

        $this->assertTrue($client->can('update', $address));
        $other = User::factory()->create();
        $this->assertFalse($other->can('update', $address));
    }
}

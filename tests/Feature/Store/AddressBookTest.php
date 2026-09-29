<?php

declare(strict_types=1);

namespace Tests\Feature\Store;

use App\Actions\Client\ManageAddresses;
use App\Models\Address;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddressBookTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function payload(array $override = []): array
    {
        return ['recipient_name' => 'Nguyễn Văn A', 'phone' => '0901234567', 'line1' => '1 Lê Lợi', 'city' => 'TP.HCM', ...$override];
    }

    public function test_guests_are_redirected(): void
    {
        $this->get('/account/addresses')->assertRedirect(route('login'));
        $this->post('/account/addresses', $this->payload())->assertRedirect(route('login'));
    }

    public function test_first_address_becomes_default_and_later_ones_do_not(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/account/addresses', $this->payload())->assertRedirect(route('addresses.index'));
        $this->actingAs($user)->post('/account/addresses', $this->payload(['line1' => '2 Trần Phú']));

        $this->assertSame([true, false], $user->addresses()->orderBy('id')->pluck('is_default')->all());
    }

    public function test_choosing_default_moves_the_flag_and_keeps_exactly_one(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/account/addresses', $this->payload());
        $this->actingAs($user)->post('/account/addresses', $this->payload(['line1' => 'B', 'is_default' => '1']));

        $this->assertSame(1, $user->addresses()->where('is_default', true)->count());
        $this->assertSame('B', $user->addresses()->where('is_default', true)->value('line1'));

        $first = $user->addresses()->orderBy('id')->first();
        $this->actingAs($user)->patch("/account/addresses/{$first->id}/default")->assertSessionHas('status');
        $this->assertSame([$first->id], $user->addresses()->where('is_default', true)->pluck('id')->all());
    }

    public function test_deleting_the_default_promotes_another(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/account/addresses', $this->payload(['line1' => 'A']));
        $this->actingAs($user)->post('/account/addresses', $this->payload(['line1' => 'B']));
        $default = $user->addresses()->where('is_default', true)->first();

        $this->actingAs($user)->delete("/account/addresses/{$default->id}");

        $this->assertSame(1, $user->addresses()->count());
        $this->assertTrue($user->addresses()->first()->is_default);
    }

    public function test_update_and_validation(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/account/addresses', $this->payload());
        $address = $user->addresses()->firstOrFail();

        $this->actingAs($user)->put("/account/addresses/{$address->id}", $this->payload(['city' => 'Hà Nội']))->assertSessionHasNoErrors();
        $this->assertSame('Hà Nội', $address->fresh()->city);

        $this->actingAs($user)->put("/account/addresses/{$address->id}", $this->payload(['phone' => 'abc']))->assertSessionHasErrors('phone');
        $this->actingAs($user)->post('/account/addresses', $this->payload(['city' => '']))->assertSessionHasErrors('city');
        $this->actingAs($user)->post('/account/addresses', $this->payload(['line1' => str_repeat('x', 256)]))->assertSessionHasErrors('line1');
    }

    public function test_users_cannot_touch_each_others_addresses(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($owner)->post('/account/addresses', $this->payload());
        $address = $owner->addresses()->firstOrFail();

        $this->actingAs($other)->get("/account/addresses/{$address->id}/edit")->assertForbidden();
        $this->actingAs($other)->put("/account/addresses/{$address->id}", $this->payload(['city' => 'Hack']))->assertForbidden();
        $this->actingAs($other)->patch("/account/addresses/{$address->id}/default")->assertForbidden();
        $this->actingAs($other)->delete("/account/addresses/{$address->id}")->assertForbidden();
        $this->assertSame('TP.HCM', $address->fresh()->city);
        $this->actingAs($other)->get('/account/addresses')->assertDontSee('1 Lê Lợi');
    }

    public function test_mass_assignment_of_owner_is_ignored(): void
    {
        $user = User::factory()->create();
        $victim = User::factory()->create();

        $this->actingAs($user)->post('/account/addresses', $this->payload(['user_id' => $victim->id]));

        $this->assertSame(1, $user->addresses()->count());
        $this->assertSame(0, $victim->addresses()->count());
    }

    public function test_limit_of_addresses(): void
    {
        $user = User::factory()->create();
        foreach (range(1, ManageAddresses::MAX) as $i) {
            Address::create(['user_id' => $user->id] + $this->payload(['line1' => "Số {$i}"]));
        }

        $this->actingAs($user)->post('/account/addresses', $this->payload())->assertSessionHasErrors('notice');
        $this->assertSame(ManageAddresses::MAX, $user->addresses()->count());
        $this->actingAs($user)->get('/account/addresses')->assertOk()->assertSee('đã lưu tối đa');
    }

    public function test_page_escapes_content_and_checkout_uses_saved_addresses(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/account/addresses', $this->payload(['recipient_name' => '<script>alert(1)</script>']));

        $this->actingAs($user)->get('/account/addresses')->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertSee('Mặc định');
        $this->actingAs($user)->get('/account')->assertSee('Sổ địa chỉ');
    }
}

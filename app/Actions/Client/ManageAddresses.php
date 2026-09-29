<?php

declare(strict_types=1);

namespace App\Actions\Client;

use App\Models\Address;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Address book rules: at most MAX addresses, exactly one default (the first one added, or the chosen one). */
class ManageAddresses
{
    public const MAX = 10;

    /** @param  array<string, mixed>  $data */
    public function create(User $user, array $data, bool $makeDefault = false): Address
    {
        return DB::transaction(function () use ($user, $data, $makeDefault): Address {
            // Serialise per user so two simultaneous requests cannot both slip past the limit or both become default.
            User::whereKey($user->id)->lockForUpdate()->first();

            if ($user->addresses()->count() >= self::MAX) {
                throw ValidationException::withMessages(['notice' => 'Bạn chỉ có thể lưu tối đa '.self::MAX.' địa chỉ.']);
            }

            $isFirst = ! $user->addresses()->exists();
            $address = $user->addresses()->create($data + ['country' => 'VN']);

            if ($isFirst || $makeDefault) {
                $this->setDefault($user, $address);
            }

            return $address->refresh();
        });
    }

    /** @param  array<string, mixed>  $data */
    public function update(Address $address, array $data, bool $makeDefault = false): Address
    {
        return DB::transaction(function () use ($address, $data, $makeDefault): Address {
            $address->update($data);

            if ($makeDefault) {
                $this->setDefault($address->user, $address);
            }

            return $address->refresh();
        });
    }

    public function setDefault(User $user, Address $address): void
    {
        DB::transaction(function () use ($user, $address): void {
            $user->addresses()->whereKeyNot($address->id)->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });
    }

    public function delete(Address $address): void
    {
        DB::transaction(function () use ($address): void {
            $user = $address->user;
            $wasDefault = $address->is_default;
            $address->delete();

            if ($wasDefault && ($next = $user->addresses()->orderBy('id')->first())) {
                $next->update(['is_default' => true]);
            }
        });
    }
}

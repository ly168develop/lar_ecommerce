<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Models\Coupon;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

class SaveCoupon
{
    private const FIELDS = ['code', 'type', 'value', 'min_order_total', 'max_discount', 'usage_limit', 'per_user_limit', 'starts_at', 'ends_at', 'is_active'];

    public function __construct(private readonly AuditLogger $audit) {}

    /** @param  array<string, mixed>  $data */
    public function __invoke(?Coupon $coupon, array $data): Coupon
    {
        return DB::transaction(function () use ($coupon, $data): Coupon {
            $creating = $coupon === null;
            $coupon ??= new Coupon;
            $before = $creating ? [] : $this->snapshot($coupon);

            $coupon->fill(collect($data)->only(self::FIELDS)->all());
            $coupon->min_order_total ??= 0;
            $coupon->is_active = (bool) ($data['is_active'] ?? false);
            $coupon->save();

            $creating
                ? $this->audit->record('create', $coupon, [], $this->snapshot($coupon))
                : $this->audit->recordChanges('update', $coupon, $before, $this->snapshot($coupon));

            return $coupon;
        });
    }

    public function delete(Coupon $coupon): void
    {
        DB::transaction(function () use ($coupon): void {
            $this->audit->record('delete', $coupon, ['code' => $coupon->code]);
            $coupon->delete();
        });
    }

    /** @return array<string, mixed> */
    private function snapshot(Coupon $coupon): array
    {
        return collect($coupon->only(self::FIELDS))
            ->map(fn ($v) => $v instanceof \BackedEnum ? $v->value : ($v instanceof \DateTimeInterface ? $v->format('Y-m-d H:i') : $v))
            ->all();
    }
}

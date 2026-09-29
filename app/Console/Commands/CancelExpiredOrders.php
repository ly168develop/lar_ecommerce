<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\Orders\OrderService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

#[Signature('orders:cancel-expired')]
#[Description('Cancel pending orders whose online/bank-transfer payment never arrived, releasing their stock')]
class CancelExpiredOrders extends Command
{
    private const ONLINE = [PaymentMethod::Vnpay, PaymentMethod::Momo, PaymentMethod::Stripe];

    public function handle(OrderService $orders): int
    {
        $online = now()->subMinutes((int) config('shop.order.online_payment_ttl_minutes'));
        $transfer = now()->subHours((int) config('shop.order.bank_transfer_ttl_hours'));

        $expired = Order::query()
            ->where('status', OrderStatus::Pending->value)
            ->whereIn('payment_status', [PaymentStatus::Unpaid->value, PaymentStatus::Pending->value, PaymentStatus::Failed->value])
            ->where(function (Builder $q) use ($online, $transfer) {
                $q->where(fn (Builder $o) => $o->where('placed_at', '<', $online)->whereHas('payments', fn (Builder $p) => $p
                    ->whereIn('method', array_map(fn ($m) => $m->value, self::ONLINE))))
                    ->orWhere(fn (Builder $o) => $o->where('placed_at', '<', $transfer)->whereHas('payments', fn (Builder $p) => $p
                        ->where('method', PaymentMethod::BankTransfer->value)));
            })
            ->get();

        $cancelled = 0;
        foreach ($expired as $order) {
            try {
                $orders->transition($order, OrderStatus::Cancelled, null, 'Quá hạn thanh toán, hệ thống tự huỷ đơn.');
                $cancelled++;
            } catch (ValidationException) {
                // Status changed under us (paid / cancelled by someone else): nothing to do.
            }
        }

        $this->info("Cancelled {$cancelled} expired order(s).");

        return self::SUCCESS;
    }
}

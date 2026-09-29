<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class OrderRepository
{
    /**
     * @param  array{q?: ?string, status?: ?string, payment_status?: ?string, from?: ?string, to?: ?string, needs_refund?: ?bool}  $filters
     * @return LengthAwarePaginator<int, Order>
     */
    public function paginateForAdmin(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        return Order::query()
            ->with(['payments:id,order_id,method,status'])
            ->withCount('items')
            ->when($filters['q'] ?? null, function (Builder $query, string $term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $query->where(fn (Builder $q) => $q
                    ->where('code', 'like', $like)
                    ->orWhere('customer_name', 'like', $like)
                    ->orWhere('customer_email', 'like', $like)
                    ->orWhere('customer_phone', 'like', $like));
            })
            ->when($filters['status'] ?? null, fn (Builder $q, string $s) => $q->where('status', $s))
            ->when($filters['payment_status'] ?? null, fn (Builder $q, string $s) => $q->where('payment_status', $s))
            ->when($filters['from'] ?? null, fn (Builder $q, string $d) => $q->where('placed_at', '>=', $d.' 00:00:00'))
            ->when($filters['to'] ?? null, fn (Builder $q, string $d) => $q->where('placed_at', '<=', $d.' 23:59:59'))
            ->when($filters['needs_refund'] ?? false, fn (Builder $q) => $q
                ->where('status', OrderStatus::Cancelled->value)
                ->where('payment_status', PaymentStatus::Paid->value))
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }
}

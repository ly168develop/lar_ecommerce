<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class DashboardService
{
    /**
     * @return array{revenue: int, orders: int, pending_orders: int, customers: int, products: int, low_stock: int}
     */
    public function stats(): array
    {
        return [
            'revenue' => (int) Order::query()
                ->where('payment_status', PaymentStatus::Paid->value)
                ->whereNotIn('status', [OrderStatus::Cancelled->value, OrderStatus::Refunded->value])
                ->sum('grand_total'),
            'orders' => Order::count(),
            'pending_orders' => Order::where('status', OrderStatus::Pending->value)->count(),
            'customers' => User::whereHas('roles', fn ($q) => $q->where('slug', Role::CLIENT))->count(),
            'products' => Product::where('status', ProductStatus::Active->value)->count(),
            'low_stock' => Inventory::whereRaw('quantity - reserved <= low_stock_threshold')->count(),
        ];
    }

    /** @return Collection<int, Order> */
    public function recentOrders(int $limit = 5): Collection
    {
        return Order::latest('id')->limit($limit)->get();
    }

    /** @return Collection<int, User> */
    public function recentCustomers(int $limit = 5): Collection
    {
        return User::whereHas('roles', fn ($q) => $q->where('slug', Role::CLIENT))
            ->latest('id')->limit($limit)->get();
    }

    /** @return Collection<int, Review> */
    public function recentReviews(int $limit = 5): Collection
    {
        return Review::with(['product' => fn ($q) => $q->withTrashed()->select('id', 'name', 'deleted_at'), 'user:id,name'])->latest('id')->limit($limit)->get();
    }
}

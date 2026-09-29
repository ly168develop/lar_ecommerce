<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Inventory;
use App\Models\Role;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Read-only figures for the dashboard and the report pages.
 *
 * Definitions (kept identical everywhere):
 *  - "valid order": not cancelled and not refunded.
 *  - revenue: grand_total of valid orders whose payment is `paid`, dated by `placed_at`.
 *  - units/product sales: quantities on valid orders (paid or not).
 */
class ReportService
{
    public const MAX_DAYS = 366;

    /**
     * Normalise a requested range: default the last 30 days, swap reversed dates, cap the length.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function range(?string $from, ?string $to): array
    {
        $end = $this->parse($to)?->endOfDay() ?? CarbonImmutable::now()->endOfDay();
        $start = $this->parse($from)?->startOfDay() ?? $end->subDays(29)->startOfDay();

        if ($start->gt($end)) {
            [$start, $end] = [$end->startOfDay(), $start->endOfDay()];
        }

        if ($start->diffInDays($end) > self::MAX_DAYS) {
            $start = $end->subDays(self::MAX_DAYS)->startOfDay();
        }

        return [$start, $end];
    }

    /**
     * Daily (or monthly for long ranges) revenue and order counts, with empty periods filled with zero.
     *
     * @return Collection<int, array{key: string, label: string, revenue: int, orders: int}>
     */
    public function salesSeries(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $monthly = $from->diffInDays($to) > 92;
        $format = $monthly ? '%Y-%m' : '%Y-%m-%d';

        $rows = $this->validOrders($from, $to)
            ->selectRaw("DATE_FORMAT(placed_at, '{$format}') as period")
            ->selectRaw('COUNT(*) as orders')
            ->selectRaw('COALESCE(SUM(CASE WHEN payment_status = ? THEN grand_total ELSE 0 END), 0) as revenue', [PaymentStatus::Paid->value])
            ->groupBy('period')
            ->get()
            ->keyBy('period');

        $series = collect();
        $cursor = $monthly ? $from->startOfMonth() : $from->startOfDay();

        while ($cursor->lte($to)) {
            $key = $cursor->format($monthly ? 'Y-m' : 'Y-m-d');
            $row = $rows->get($key);
            $series->push([
                'key' => $key,
                'label' => $cursor->format($monthly ? 'm/Y' : 'd/m'),
                'revenue' => (int) ($row->revenue ?? 0),
                'orders' => (int) ($row->orders ?? 0),
            ]);
            $cursor = $monthly ? $cursor->addMonth() : $cursor->addDay();
        }

        return $series;
    }

    /**
     * @return array{revenue: int, orders: int, paid_orders: int, average_order: int, items: int, discounts: int, shipping: int}
     */
    public function salesSummary(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $valid = $this->validOrders($from, $to);

        $row = (clone $valid)
            ->selectRaw('COUNT(*) as orders')
            ->selectRaw('COALESCE(SUM(discount_total), 0) as discounts')
            ->selectRaw('COALESCE(SUM(shipping_total), 0) as shipping')
            ->selectRaw('SUM(CASE WHEN payment_status = ? THEN 1 ELSE 0 END) as paid_orders', [PaymentStatus::Paid->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN payment_status = ? THEN grand_total ELSE 0 END), 0) as revenue', [PaymentStatus::Paid->value])
            ->first();

        $items = (int) DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereBetween('orders.placed_at', [$from, $to])
            ->whereNotIn('orders.status', $this->invalidStatuses())
            ->sum('order_items.quantity');

        $paid = (int) $row->paid_orders;

        return [
            'revenue' => (int) $row->revenue,
            'orders' => (int) $row->orders,
            'paid_orders' => $paid,
            'average_order' => $paid > 0 ? intdiv((int) $row->revenue, $paid) : 0,
            'items' => $items,
            'discounts' => (int) $row->discounts,
            'shipping' => (int) $row->shipping,
        ];
    }

    /**
     * Every status, including zeros, for orders placed in the range.
     *
     * @return array<string, int> status value => count
     */
    public function ordersByStatus(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $counts = DB::table('orders')->whereBetween('placed_at', [$from, $to])
            ->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return collect(OrderStatus::cases())->mapWithKeys(fn (OrderStatus $s) => [$s->value => (int) ($counts[$s->value] ?? 0)])->all();
    }

    /**
     * @return Collection<int, object{name: string, orders: int, units: int, revenue: int}>
     */
    public function revenueByCategory(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->whereBetween('orders.placed_at', [$from, $to])
            ->whereNotIn('orders.status', $this->invalidStatuses())
            ->where('orders.payment_status', PaymentStatus::Paid->value)
            ->selectRaw("COALESCE(categories.name, 'Khác') as name")
            ->selectRaw('COUNT(DISTINCT orders.id) as orders')
            ->selectRaw('SUM(order_items.quantity) as units')
            ->selectRaw('SUM(order_items.line_total) as revenue')
            ->groupBy('name')
            ->orderByDesc('revenue')
            ->get()
            ->map(fn ($r) => (object) ['name' => $r->name, 'orders' => (int) $r->orders, 'units' => (int) $r->units, 'revenue' => (int) $r->revenue]);
    }

    /**
     * Best sellers by units sold (names come from the order snapshot so deleted products still appear).
     *
     * @return Collection<int, object{name: string, sku: string, units: int, revenue: int}>
     */
    public function topProducts(CarbonImmutable $from, CarbonImmutable $to, int $limit = 10): Collection
    {
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereBetween('orders.placed_at', [$from, $to])
            ->whereNotIn('orders.status', $this->invalidStatuses())
            ->selectRaw('MAX(order_items.product_name) as name')
            ->selectRaw('MAX(order_items.sku) as sku')
            ->selectRaw('SUM(order_items.quantity) as units')
            ->selectRaw('SUM(order_items.line_total) as revenue')
            ->groupByRaw('COALESCE(order_items.product_id, 0), COALESCE(order_items.variant_id, 0), order_items.sku')
            ->orderByDesc('units')->orderByDesc('revenue')
            ->limit($limit)
            ->get()
            ->map(fn ($r) => (object) ['name' => $r->name, 'sku' => $r->sku, 'units' => (int) $r->units, 'revenue' => (int) $r->revenue]);
    }

    /**
     * @return Collection<int, array{label: string, customers: int}>
     */
    public function newCustomersSeries(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $monthly = $from->diffInDays($to) > 92;
        $format = $monthly ? '%Y-%m' : '%Y-%m-%d';

        $rows = DB::table('users')
            ->join('role_user', 'role_user.user_id', '=', 'users.id')
            ->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->where('roles.slug', Role::CLIENT)
            ->whereNull('users.deleted_at')
            ->whereBetween('users.created_at', [$from, $to])
            ->selectRaw("DATE_FORMAT(users.created_at, '{$format}') as period, COUNT(*) as total")
            ->groupBy('period')->pluck('total', 'period');

        $series = collect();
        $cursor = $monthly ? $from->startOfMonth() : $from->startOfDay();
        while ($cursor->lte($to)) {
            $series->push([
                'label' => $cursor->format($monthly ? 'm/Y' : 'd/m'),
                'customers' => (int) ($rows[$cursor->format($monthly ? 'Y-m' : 'Y-m-d')] ?? 0),
            ]);
            $cursor = $monthly ? $cursor->addMonth() : $cursor->addDay();
        }

        return $series;
    }

    /** @return array{total: int, new: int, buyers: int, repeat: int} */
    public function customerSummary(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $clients = fn () => User::query()->whereHas('roles', fn ($q) => $q->where('slug', Role::CLIENT));

        $buyerCounts = DB::table('orders')
            ->whereBetween('placed_at', [$from, $to])
            ->whereNotIn('status', $this->invalidStatuses())
            ->whereNotNull('user_id')
            ->groupBy('user_id')
            ->selectRaw('user_id, COUNT(*) as total')
            ->pluck('total');

        return [
            'total' => $clients()->count(),
            'new' => $clients()->whereBetween('created_at', [$from, $to])->count(),
            'buyers' => $buyerCounts->count(),
            'repeat' => $buyerCounts->filter(fn ($n) => $n > 1)->count(),
        ];
    }

    /**
     * Highest-spending customers (paid, valid orders) in the range.
     *
     * @return Collection<int, object{name: string, email: string, orders: int, spent: int}>
     */
    public function topCustomers(CarbonImmutable $from, CarbonImmutable $to, int $limit = 10): Collection
    {
        return $this->validOrders($from, $to)
            ->where('payment_status', PaymentStatus::Paid->value)
            ->whereNotNull('user_id')
            ->selectRaw('MAX(customer_name) as name, MAX(customer_email) as email, COUNT(*) as orders, SUM(grand_total) as spent')
            ->groupBy('user_id')
            ->orderByDesc('spent')
            ->limit($limit)
            ->get()
            ->map(fn ($r) => (object) ['name' => $r->name, 'email' => $r->email, 'orders' => (int) $r->orders, 'spent' => (int) $r->spent]);
    }

    /**
     * Stock position per sellable unit (live products only), plus totals.
     *
     * @return array{rows: Collection<int, object>, totals: array{units: int, cost_value: int, retail_value: int, low: int, out: int}}
     */
    public function inventory(): array
    {
        $rows = Inventory::query()
            ->join('products', 'products.id', '=', 'inventories.product_id')
            ->leftJoin('product_variants', 'product_variants.id', '=', 'inventories.variant_id')
            ->whereNull('products.deleted_at')
            ->select('inventories.*')
            ->selectRaw('products.name as product_name, products.sku as product_sku, products.cost_price, products.price')
            ->selectRaw('product_variants.name as variant_name, product_variants.sku as variant_sku, product_variants.price as variant_price')
            ->orderByRaw('(inventories.quantity - inventories.reserved) asc')
            ->get()
            ->map(function ($r) {
                $available = max(0, (int) $r->quantity - (int) $r->reserved);
                $unitPrice = (int) ($r->variant_price ?? $r->price);

                return (object) [
                    'name' => $r->product_name.($r->variant_name ? " — {$r->variant_name}" : ''),
                    'sku' => $r->variant_sku ?? $r->product_sku,
                    'quantity' => (int) $r->quantity,
                    'reserved' => (int) $r->reserved,
                    'available' => $available,
                    'threshold' => (int) $r->low_stock_threshold,
                    'cost_value' => (int) $r->quantity * (int) ($r->cost_price ?? 0),
                    'retail_value' => (int) $r->quantity * $unitPrice,
                    'state' => $available === 0 ? 'out' : ($available <= (int) $r->low_stock_threshold ? 'low' : 'ok'),
                ];
            });

        return [
            'rows' => $rows,
            'totals' => [
                'units' => (int) $rows->sum('quantity'),
                'cost_value' => (int) $rows->sum('cost_value'),
                'retail_value' => (int) $rows->sum('retail_value'),
                'low' => $rows->where('state', 'low')->count(),
                'out' => $rows->where('state', 'out')->count(),
            ],
        ];
    }

    private function validOrders(CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return DB::table('orders')
            ->whereBetween('placed_at', [$from, $to])
            ->whereNotIn('status', $this->invalidStatuses());
    }

    /** @return list<string> */
    private function invalidStatuses(): array
    {
        return [OrderStatus::Cancelled->value, OrderStatus::Refunded->value];
    }

    private function parse(?string $date): ?CarbonImmutable
    {
        try {
            return $date ? CarbonImmutable::createFromFormat('Y-m-d', $date) : null;
        } catch (\Throwable) {
            return null;
        }
    }
}

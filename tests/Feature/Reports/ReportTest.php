<?php

declare(strict_types=1);

namespace Tests\Feature\Reports;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\Reports\CsvExporter;
use App\Services\Reports\ReportService;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private ReportService $reports;

    private User $manager;

    private User $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolePermissionSeeder::class, UserSeeder::class]);
        $this->reports = app(ReportService::class);
        $this->manager = User::where('email', 'manager@example.com')->firstOrFail();
        $this->client = User::where('email', 'client@example.com')->firstOrFail();
    }

    private function order(string $placedAt, OrderStatus $status, PaymentStatus $payment, int $total, array $items = [], ?User $user = null): Order
    {
        $order = Order::create([
            'code' => 'ORD-'.uniqid(), 'user_id' => ($user ?? $this->client)->id, 'status' => $status, 'payment_status' => $payment,
            'subtotal' => $total, 'discount_total' => 0, 'shipping_total' => 0, 'grand_total' => $total,
            'shipping_address' => ['city' => 'HCM'], 'customer_name' => ($user ?? $this->client)->name, 'customer_email' => ($user ?? $this->client)->email,
            'customer_phone' => '0900000000', 'placed_at' => $placedAt,
        ]);

        foreach ($items ?: [['name' => 'Sản phẩm mẫu', 'sku' => 'SKU-1', 'qty' => 1, 'total' => $total, 'product' => null]] as $item) {
            OrderItem::create([
                'order_id' => $order->id, 'product_id' => $item['product']?->id, 'product_name' => $item['name'], 'sku' => $item['sku'],
                'unit_price' => intdiv($item['total'], $item['qty']), 'quantity' => $item['qty'], 'line_total' => $item['total'],
            ]);
        }

        return $order;
    }

    private function range(string $from = '2026-09-01', string $to = '2026-09-30'): array
    {
        return $this->reports->range($from, $to);
    }

    private function fixtures(): void
    {
        $this->order('2026-09-10 10:00', OrderStatus::Delivered, PaymentStatus::Paid, 200000, [['name' => 'Áo', 'sku' => 'A', 'qty' => 2, 'total' => 200000, 'product' => null]]);
        $this->order('2026-09-10 15:00', OrderStatus::Confirmed, PaymentStatus::Unpaid, 100000, [['name' => 'Quần', 'sku' => 'Q', 'qty' => 1, 'total' => 100000, 'product' => null]]);
        $this->order('2026-09-11 09:00', OrderStatus::Cancelled, PaymentStatus::Paid, 500000);
        $this->order('2026-09-12 09:00', OrderStatus::Refunded, PaymentStatus::Refunded, 300000);
        $this->order('2026-08-01 09:00', OrderStatus::Delivered, PaymentStatus::Paid, 900000);
    }

    // --- ranges ---

    public function test_range_defaults_to_the_last_30_days_and_normalises_input(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-09-29 12:00'));

        [$from, $to] = $this->reports->range(null, null);
        $this->assertSame(['2026-08-31', '2026-09-29'], [$from->format('Y-m-d'), $to->format('Y-m-d')]);

        [$from, $to] = $this->reports->range('2026-09-20', '2026-09-10'); // reversed
        $this->assertSame(['2026-09-10', '2026-09-20'], [$from->format('Y-m-d'), $to->format('Y-m-d')]);

        [$from] = $this->reports->range('2020-01-01', '2026-09-10'); // capped
        $this->assertSame(366, (int) $from->diffInDays(CarbonImmutable::parse('2026-09-10')));

        [$from, $to] = $this->reports->range('not-a-date', 'garbage');
        $this->assertSame('2026-09-29', $to->format('Y-m-d'));
        $this->assertSame('2026-08-31', $from->format('Y-m-d'));
    }

    // --- sales ---

    public function test_sales_summary_counts_only_valid_orders_and_paid_revenue(): void
    {
        $this->fixtures();

        $s = $this->reports->salesSummary(...$this->range());

        $this->assertSame(200000, $s['revenue'], 'only the paid, non-cancelled, non-refunded order');
        $this->assertSame(2, $s['orders']);
        $this->assertSame(1, $s['paid_orders']);
        $this->assertSame(200000, $s['average_order']);
        $this->assertSame(3, $s['items']);
    }

    public function test_sales_series_is_daily_and_filled_with_zeros(): void
    {
        $this->fixtures();

        $series = $this->reports->salesSeries(...$this->range());

        $this->assertCount(30, $series);
        $day = $series->firstWhere('key', '2026-09-10');
        $this->assertSame([2, 200000, '10/09'], [$day['orders'], $day['revenue'], $day['label']]);
        $this->assertSame(0, $series->firstWhere('key', '2026-09-11')['orders'], 'cancelled order is excluded');
        $this->assertSame(0, $series->firstWhere('key', '2026-09-01')['revenue']);
    }

    public function test_long_ranges_group_by_month(): void
    {
        $this->fixtures();

        $series = $this->reports->salesSeries(...$this->range('2026-05-01', '2026-09-30'));

        $this->assertSame(['2026-05', '2026-06', '2026-07', '2026-08', '2026-09'], $series->pluck('key')->all());
        $this->assertSame(900000, $series->firstWhere('key', '2026-08')['revenue']);
        $this->assertSame(200000, $series->firstWhere('key', '2026-09')['revenue']);
    }

    public function test_orders_by_status_lists_every_status(): void
    {
        $this->fixtures();

        $counts = $this->reports->ordersByStatus(...$this->range());

        $this->assertSame(['pending' => 0, 'confirmed' => 1, 'processing' => 0, 'shipping' => 0, 'delivered' => 1, 'cancelled' => 1, 'refunded' => 1], $counts);
    }

    public function test_revenue_by_category_uses_paid_valid_orders_and_groups_orphans(): void
    {
        $clothes = Category::factory()->create(['name' => 'Thời trang']);
        $shirt = Product::factory()->create(['category_id' => $clothes->id]);
        $this->order('2026-09-05 10:00', OrderStatus::Delivered, PaymentStatus::Paid, 300000, [['name' => 'Áo', 'sku' => 'A', 'qty' => 3, 'total' => 300000, 'product' => $shirt]]);
        $this->order('2026-09-06 10:00', OrderStatus::Delivered, PaymentStatus::Paid, 50000, [['name' => 'Đã xoá', 'sku' => 'X', 'qty' => 1, 'total' => 50000, 'product' => null]]);
        $this->order('2026-09-07 10:00', OrderStatus::Confirmed, PaymentStatus::Unpaid, 999000, [['name' => 'Chưa trả', 'sku' => 'U', 'qty' => 1, 'total' => 999000, 'product' => $shirt]]);

        $rows = $this->reports->revenueByCategory(...$this->range());

        $this->assertSame([['Thời trang', 300000, 3], ['Khác', 50000, 1]], $rows->map(fn ($r) => [$r->name, $r->revenue, $r->units])->all());
    }

    // --- products ---

    public function test_top_products_rank_by_units_and_survive_deleted_products(): void
    {
        $this->order('2026-09-05 10:00', OrderStatus::Delivered, PaymentStatus::Paid, 500000, [
            ['name' => 'Bán chạy', 'sku' => 'HOT', 'qty' => 5, 'total' => 250000, 'product' => null],
            ['name' => 'Ế', 'sku' => 'SLOW', 'qty' => 1, 'total' => 100000, 'product' => null],
        ]);
        $this->order('2026-09-06 10:00', OrderStatus::Confirmed, PaymentStatus::Unpaid, 60000, [['name' => 'Bán chạy', 'sku' => 'HOT', 'qty' => 2, 'total' => 60000, 'product' => null]]);
        $this->order('2026-09-07 10:00', OrderStatus::Cancelled, PaymentStatus::Unpaid, 900000, [['name' => 'Bán chạy', 'sku' => 'HOT', 'qty' => 50, 'total' => 900000, 'product' => null]]);

        $top = $this->reports->topProducts(...$this->range());

        $this->assertSame([['Bán chạy', 7, 310000], ['Ế', 1, 100000]], $top->map(fn ($r) => [$r->name, $r->units, $r->revenue])->all());
        $this->assertCount(1, $this->reports->topProducts(...$this->range(), limit: 1));
    }

    // --- customers ---

    public function test_customer_figures(): void
    {
        $this->client->forceFill(['created_at' => '2026-01-01 10:00'])->save();
        $repeat = User::factory()->create(['created_at' => '2026-09-03 10:00']);
        $repeat->roles()->sync([Role::where('slug', 'client')->value('id')]);
        $once = User::factory()->create(['created_at' => '2026-08-01 10:00']);
        $once->roles()->sync([Role::where('slug', 'client')->value('id')]);
        $this->order('2026-09-05 10:00', OrderStatus::Delivered, PaymentStatus::Paid, 100000, user: $repeat);
        $this->order('2026-09-06 10:00', OrderStatus::Delivered, PaymentStatus::Paid, 150000, user: $repeat);
        $this->order('2026-09-07 10:00', OrderStatus::Delivered, PaymentStatus::Paid, 70000, user: $once);
        $this->order('2026-09-08 10:00', OrderStatus::Cancelled, PaymentStatus::Unpaid, 999000, user: $once);

        $summary = $this->reports->customerSummary(...$this->range());
        $this->assertSame(['total' => 3, 'new' => 1, 'buyers' => 2, 'repeat' => 1], $summary);

        $top = $this->reports->topCustomers(...$this->range());
        $this->assertSame([250000, 2], [$top[0]->spent, $top[0]->orders]);
        $this->assertSame(70000, $top[1]->spent);

        $series = $this->reports->newCustomersSeries(...$this->range());
        $this->assertSame(1, $series->firstWhere('label', '03/09')['customers']);
    }

    // --- inventory ---

    public function test_inventory_report_values_states_and_excludes_deleted_products(): void
    {
        $stock = app(InventoryService::class);
        $ok = Product::factory()->create(['name' => 'Đủ hàng', 'cost_price' => 1000, 'price' => 2000]);
        $low = Product::factory()->create(['name' => 'Sắp hết', 'cost_price' => 500, 'price' => 900]);
        $out = Product::factory()->create(['name' => 'Hết hàng', 'cost_price' => null, 'price' => 700]);
        $gone = Product::factory()->create(['name' => 'Đã xoá']);
        $stock->receive($ok, null, 50);
        $stock->receive($low, null, 3);
        $stock->ensure($out);
        $stock->receive($gone, null, 9);
        $gone->delete();

        $report = $this->reports->inventory();

        $this->assertSame(['Hết hàng', 'Sắp hết', 'Đủ hàng'], $report['rows']->pluck('name')->all());
        $this->assertSame(['out', 'low', 'ok'], $report['rows']->pluck('state')->all());
        $this->assertSame([53, 51500, 1, 1], [$report['totals']['units'], $report['totals']['cost_value'], $report['totals']['low'], $report['totals']['out']]);
        $this->assertSame(50 * 2000 + 3 * 900, $report['totals']['retail_value']);
    }

    // --- HTTP ---

    public function test_pages_need_the_reports_permission(): void
    {
        $this->get('/admin/reports')->assertRedirect(route('login'));
        $this->actingAs($this->client)->get('/admin/reports')->assertForbidden();
        $this->actingAs($this->client)->get('/admin/reports/sales/export')->assertForbidden();

        foreach (['', '/sales', '/products', '/customers', '/inventory'] as $suffix) {
            $this->actingAs($this->manager)->get('/admin/reports'.$suffix)->assertOk();
        }
    }

    public function test_unknown_report_is_404_and_bad_dates_are_rejected(): void
    {
        $this->actingAs($this->manager)->get('/admin/reports/secrets')->assertNotFound();
        $this->actingAs($this->manager)->get('/admin/reports/secrets/export')->assertNotFound();
        $this->actingAs($this->manager)->get('/admin/reports/sales?from=yesterday')->assertSessionHasErrors('from');
    }

    public function test_sales_page_shows_numbers_and_valid_chart_data(): void
    {
        $this->fixtures();

        $response = $this->actingAs($this->manager)->get('/admin/reports/sales?from=2026-09-01&to=2026-09-30')->assertOk()
            ->assertSee('200.000 ₫')->assertSee('Kỳ báo cáo: 01/09/2026 – 30/09/2026');

        preg_match_all('/data-chart="(.*?)"/s', $response->getContent(), $matches);
        $this->assertCount(2, $matches[1]);
        foreach ($matches[1] as $json) {
            $chart = json_decode(html_entity_decode($json), true, flags: JSON_THROW_ON_ERROR);
            $this->assertCount(count($chart['labels']), $chart['datasets'][0]['data']);
        }
    }

    public function test_dashboard_renders_charts_and_top_products(): void
    {
        $this->order(now()->subDay()->format('Y-m-d 10:00'), OrderStatus::Delivered, PaymentStatus::Paid, 200000, [['name' => 'Bán chạy nhất', 'sku' => 'T', 'qty' => 2, 'total' => 200000, 'product' => null]]);

        $this->actingAs($this->manager)->get('/admin')->assertOk()
            ->assertSee('Doanh thu 30 ngày qua')->assertSee('id="dashRevenue"', false)->assertSee('Bán chạy nhất');
    }

    // --- CSV ---

    public function test_csv_export_has_bom_headers_and_the_report_rows(): void
    {
        $this->fixtures();

        $response = $this->actingAs($this->manager)->get('/admin/reports/sales/export?from=2026-09-01&to=2026-09-30')->assertOk();
        $csv = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Kỳ,"Số đơn","Doanh thu (VND)"', $csv);
        $this->assertStringContainsString('2026-09-10,2,200000', $csv);
        $this->assertStringContainsString('bao-cao-sales-20260901-20260930.csv', $response->headers->get('content-disposition'));
        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));
    }

    public function test_csv_neutralises_spreadsheet_formulas(): void
    {
        $exporter = new CsvExporter;

        foreach (['=SUM(A1)', '+cmd|calc', '-2+3', '@HYPERLINK("x")', "\t=1"] as $evil) {
            $this->assertStringStartsWith("'", $exporter->cell($evil), $evil);
        }
        $this->assertSame('Áo thun', $exporter->cell('Áo thun'));
        $this->assertSame('-5', $exporter->cell(-5), 'genuine numbers stay numbers');
        $this->assertSame('', $exporter->cell(null));
    }

    public function test_product_export_escapes_hostile_names(): void
    {
        $this->order('2026-09-05 10:00', OrderStatus::Delivered, PaymentStatus::Paid, 1000, [['name' => '=HYPERLINK("http://evil")', 'sku' => 'E', 'qty' => 1, 'total' => 1000, 'product' => null]]);

        $csv = $this->actingAs($this->manager)->get('/admin/reports/products/export?from=2026-09-01&to=2026-09-30')->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString(',=HYPERLINK', $csv);
    }

    public function test_inventory_export(): void
    {
        $product = Product::factory()->create(['name' => 'Kho A']);
        app(InventoryService::class)->receive($product, null, 4);

        $csv = $this->actingAs($this->manager)->get('/admin/reports/inventory/export')->streamedContent();

        $this->assertStringContainsString('Kho A', $csv);
        $this->assertStringContainsString('Sắp hết', $csv);
    }
}

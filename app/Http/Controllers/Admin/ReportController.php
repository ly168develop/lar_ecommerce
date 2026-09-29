<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Services\Reports\CsvExporter;
use App\Services\Reports\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public const REPORTS = [
        'sales' => 'Doanh thu',
        'products' => 'Sản phẩm',
        'customers' => 'Khách hàng',
        'inventory' => 'Tồn kho',
    ];

    public function __construct(private readonly ReportService $reports) {}

    public function show(Request $request, string $report = 'sales'): View
    {
        [$from, $to] = $this->dates($request);

        return view('admin.reports.show', [
            'report' => $report,
            'titles' => self::REPORTS,
            'from' => $from,
            'to' => $to,
            'data' => $this->data($report, $from, $to),
        ]);
    }

    public function export(Request $request, string $report, CsvExporter $csv): StreamedResponse
    {
        [$from, $to] = $this->dates($request);
        // The inventory export streams every row; the on-screen report only needs the totals and the lowest rows.
        $data = $report === 'inventory' ? ['rows' => $this->reports->inventoryExport()] : $this->data($report, $from, $to);
        $name = "bao-cao-{$report}-{$from->format('Ymd')}-{$to->format('Ymd')}.csv";

        [$headers, $rows] = match ($report) {
            'sales' => [
                ['Kỳ', 'Số đơn', 'Doanh thu (VND)'],
                $data['series']->map(fn ($r) => [$r['key'], $r['orders'], $r['revenue']])->all(),
            ],
            'products' => [
                ['Sản phẩm', 'SKU', 'Số lượng bán', 'Doanh thu (VND)'],
                $data['top']->map(fn ($r) => [$r->name, $r->sku, $r->units, $r->revenue])->all(),
            ],
            'customers' => [
                ['Khách hàng', 'Email', 'Số đơn', 'Chi tiêu (VND)'],
                $data['top']->map(fn ($r) => [$r->name, $r->email, $r->orders, $r->spent])->all(),
            ],
            'inventory' => [
                ['Sản phẩm', 'SKU', 'Tồn', 'Giữ chỗ', 'Khả dụng', 'Giá trị vốn (VND)', 'Giá trị bán (VND)', 'Tình trạng'],
                $data['rows']->map(fn ($r) => [$r->name, $r->sku, $r->quantity, $r->reserved, $r->available, $r->cost_value, $r->retail_value, ['ok' => 'Ổn', 'low' => 'Sắp hết', 'out' => 'Hết hàng'][$r->state]]),
            ],
            default => abort(404),
        };

        return $csv->download($name, $headers, $rows);
    }

    /** @return array<string, mixed> */
    private function data(string $report, $from, $to): array
    {
        return match ($report) {
            'sales' => [
                'summary' => $this->reports->salesSummary($from, $to),
                'series' => $this->reports->salesSeries($from, $to),
                'statuses' => $this->reports->ordersByStatus($from, $to),
                'categories' => $this->reports->revenueByCategory($from, $to),
            ],
            'products' => ['top' => $this->reports->topProducts($from, $to, 20)],
            'customers' => [
                'summary' => $this->reports->customerSummary($from, $to),
                'series' => $this->reports->newCustomersSeries($from, $to),
                'top' => $this->reports->topCustomers($from, $to, 20),
            ],
            'inventory' => $this->reports->inventory(),
            default => abort(404),
        };
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    private function dates(Request $request): array
    {
        $input = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        return $this->reports->range($input['from'] ?? null, $input['to'] ?? null);
    }

    /** @return array<string, string> status value => label, for chart legends */
    public static function statusLabels(): array
    {
        return collect(OrderStatus::cases())->mapWithKeys(fn (OrderStatus $s) => [$s->value => $s->label()])->all();
    }
}

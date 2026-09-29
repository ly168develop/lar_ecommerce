<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use App\Services\Reports\ReportService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(DashboardService $dashboard, ReportService $reports): View
    {
        [$from, $to] = $reports->range(null, null);

        return view('admin.dashboard', [
            'series' => $reports->salesSeries($from, $to),
            'statuses' => $reports->ordersByStatus($from, $to),
            'topProducts' => $reports->topProducts($from, $to, 5),
            'categories' => $reports->revenueByCategory($from, $to)->take(6),
            'stats' => $dashboard->stats(),
            'recentOrders' => $dashboard->recentOrders(),
            'recentCustomers' => $dashboard->recentCustomers(),
            'recentReviews' => $dashboard->recentReviews(),
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(DashboardService $dashboard): View
    {
        return view('admin.dashboard', [
            'stats' => $dashboard->stats(),
            'recentOrders' => $dashboard->recentOrders(),
            'recentCustomers' => $dashboard->recentCustomers(),
            'recentReviews' => $dashboard->recentReviews(),
        ]);
    }
}

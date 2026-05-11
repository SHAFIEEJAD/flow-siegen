<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardMetricsService;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(DashboardMetricsService $dashboardMetrics): Response
    {
        return Inertia::render('Admin/Dashboard', [
            'dashboard' => $dashboardMetrics->metrics(),
        ]);
    }
}

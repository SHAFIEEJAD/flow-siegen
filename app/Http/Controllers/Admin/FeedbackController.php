<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardMetricsService;
use Inertia\Inertia;
use Inertia\Response;

class FeedbackController extends Controller
{
    public function __invoke(DashboardMetricsService $dashboardMetrics): Response
    {
        return Inertia::render('Admin/Feedback/Index', [
            'feedbackIntelligence' => $dashboardMetrics->feedbackIntelligenceMetrics(),
        ]);
    }
}

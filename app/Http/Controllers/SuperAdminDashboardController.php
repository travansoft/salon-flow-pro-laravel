<?php

namespace App\Http\Controllers;

use App\Http\Requests\SuperAdmin\DashboardPeriodRequest;
use App\Services\SuperAdmin\PlatformDashboardService;
use App\Services\SuperAdminUrl;
use Illuminate\View\View;

class SuperAdminDashboardController extends Controller
{
    public function __construct(
        private PlatformDashboardService $dashboard,
        private SuperAdminUrl $superAdminUrl,
    ) {}

    public function index(DashboardPeriodRequest $request): View
    {
        $summary = $this->dashboard->summary($request->range(), $request->previousRange());

        $summary['revenuePoints'] = array_map(
            fn (array $point): array => [
                ...$point,
                'url' => $this->superAdminUrl->route('superAdmin.revenue.index', ['month' => $point['month']]),
            ],
            $summary['revenuePoints'],
        );

        return view('super-admin.dashboard', [
            ...$summary,
            'period' => $request->period(),
            'periods' => DashboardPeriodRequest::Periods,
        ]);
    }
}

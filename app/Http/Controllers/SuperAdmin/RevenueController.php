<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\PlanRepositoryInterface;
use App\Repositories\Contracts\PlatformAnalyticsRepositoryInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class RevenueController extends Controller
{
    public function __construct(
        private PlatformAnalyticsRepositoryInterface $analytics,
        private PlanRepositoryInterface $planRepository,
    ) {}

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'plan' => ['nullable', 'integer'],
            'method' => ['nullable', 'string', 'max:30'],
        ]);

        $month = isset($validated['month'])
            ? Carbon::createFromFormat('Y-m-d', "{$validated['month']}-01")->startOfMonth()
            : now()->startOfMonth();
        $from = $month->copy();
        $to = $month->copy()->endOfMonth();

        return view('super-admin.revenue.index', [
            'month' => $month,
            'previousMonth' => $month->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $month->copy()->addMonth()->isFuture() ? null : $month->copy()->addMonth()->format('Y-m'),
            'total' => $this->analytics->revenueTotal($from, $to),
            'byPlan' => $this->analytics->revenueByPlan($from, $to),
            'byMethod' => $this->analytics->revenueByMethod($from, $to),
            'payments' => $this->analytics->paymentsPaginate($from, $to, $validated['plan'] ?? null, $validated['method'] ?? null)->withQueryString(),
            'planId' => $validated['plan'] ?? null,
            'method' => $validated['method'] ?? null,
            'plans' => $this->planRepository->getActive(),
        ]);
    }
}

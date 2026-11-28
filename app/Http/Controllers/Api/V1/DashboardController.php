<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\DashboardRangeRequest;
use App\Models\BillDraft;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Services\BillDraftService;
use App\Services\DashboardService;
use App\Services\ReportService;
use App\Services\SalesInsightsService;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __construct(
        private DashboardService $dashboardService,
        private ProductRepositoryInterface $productRepository,
        private BillDraftService $billDraftService,
        private ReportService $reportService,
        private SalesInsightsService $salesInsightsService,
    ) {}

    public function index(DashboardRangeRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('dashboard.view'), 403);

        [$from, $to] = $request->range();
        $insights = $this->salesInsightsService->forRange($from, $to);
        $summary = $this->dashboardService->summaryFor($from, $to);
        $report = $this->reportService->reportFor($from, $to);

        $drafts = $request->user()->can('billing.create')
            ? $this->billDraftService->listForUser($request->user())
            : collect();

        return response()->json([
            'period' => $request->period(),
            'period_label' => $request->periodLabel(),
            'from' => $from->format('Y-m-d'),
            'to' => $to->format('Y-m-d'),
            'revenue' => (float) $summary['revenue'],
            'bill_count' => $report['billCount'],
            'customer_count' => $summary['customerCount'],
            'average_bill' => (float) $summary['averageBill'],
            'pending_payments' => (float) $summary['pendingPayments'],
            'month_revenue_change_percent' => $summary['monthRevenueChangePercent'],
            'revenue_change' => $insights['revenueChange'],
            'top_employee' => $summary['topEmployee']
                ? ['name' => $summary['topEmployee']['name'], 'revenue' => (float) $summary['topEmployee']['revenue']]
                : null,
            'top_service' => $summary['topService'],
            'daily' => array_map(fn (array $day): array => [
                'label' => $day['label'],
                'amount' => (float) $day['amount'],
                'footfall' => $day['footfall'],
            ], $insights['dailyRevenue']),
            'trend_truncated' => $insights['trendTruncated'],
            'payment_mix' => array_map(fn (array $row): array => [
                'method' => $row['method'],
                'amount' => (float) $row['amount'],
            ], $report['paymentMix']),
            'top_services' => array_map(fn (array $row): array => [
                'name' => $row['name'],
                'amount' => (float) $row['amount'],
            ], $report['topServices']),
            'low_stock_count' => $this->productRepository->getLowStock()->count(),
            'drafts' => $drafts->map(fn (BillDraft $draft): array => [
                'id' => $draft->id,
                'client_name' => $draft->client_name,
                'client_phone' => $draft->client_phone,
                'item_count' => $draft->item_count,
                'total' => (float) $draft->total,
                'updated_at' => $draft->updated_at?->toIso8601String(),
            ])->values(),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ReportRangeRequest;
use App\Http\Requests\Expenses\ExpenseFilterRequest;
use App\Http\Requests\Reports\GstReportRequest;
use App\Services\BranchContext;
use App\Services\DayBookService;
use App\Services\ExpenseSummaryService;
use App\Services\GstReportService;
use App\Services\ReportService;
use App\Services\SalesInsightsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportsController extends Controller
{
    public function __construct(
        private ReportService $reportService,
        private BranchContext $branchContext,
        private DayBookService $dayBookService,
        private SalesInsightsService $salesInsightsService,
        private GstReportService $gstReportService,
        private ExpenseSummaryService $expenseSummaryService,
    ) {}

    public function sales(ReportRangeRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('dashboard.view'), 403);

        [$from, $to] = $request->range();

        return response()->json($this->salesPayload($from, $to));
    }

    public function dayBook(ReportRangeRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('dashboard.view'), 403);

        [$from, $to] = $request->range('today');

        $book = $this->dayBookService->forRange($from, $to);

        return response()->json([
            'from' => $from->format('Y-m-d'),
            'to' => $to->format('Y-m-d'),
            'opening' => $this->floats($book['opening']),
            'closing' => $this->floats($book['closing']),
            'totals' => collect($book['totals'])->map(fn (array $row): array => [
                'in' => (float) $row['in'],
                'out' => (float) $row['out'],
            ])->all(),
            'entries' => $book['entries']->map(fn (array $entry): array => [
                'date' => $entry['date']->toIso8601String(),
                'type' => $entry['type'],
                'source' => $entry['source'],
                'reference' => $entry['reference'],
                'bill_id' => $entry['bill_id'],
                'description' => $entry['description'],
                'method' => $entry['method'],
                'amount' => (float) $entry['amount'],
            ])->values(),
        ]);
    }

    public function expenseSummary(ExpenseFilterRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('dashboard.view'), 403);

        [$from, $to] = $request->range();

        $summary = $this->expenseSummaryService->forRange($from, $to);

        return response()->json([
            'from' => $from->format('Y-m-d'),
            'to' => $to->format('Y-m-d'),
            'total' => (float) $summary['total'],
            'count' => $summary['count'],
            'categories' => $summary['categories']->map(fn (array $row): array => [
                ...$row,
                'total' => (float) $row['total'],
            ])->values(),
        ]);
    }

    public function gst(GstReportRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('dashboard.view'), 403);

        $month = $request->month();
        $report = $this->gstReportService->forMonth($month);

        return response()->json([
            'month' => $month->format('Y-m'),
            'totals' => $this->floats($report['totals']),
            'rate_summary' => collect($report['rateSummary'])->map(fn (array $row, string|int $rate): array => [
                'rate' => (float) $rate,
                ...$this->floats($row),
            ])->values(),
            'invoices' => $report['invoices']->map(fn (array $invoice): array => [
                'bill_id' => $invoice['bill_id'],
                'invoice_number' => $invoice['invoice_number'],
                'date' => $invoice['date']->toIso8601String(),
                'client' => $invoice['client'],
                'gstin' => $invoice['gstin'],
                ...$this->floats(array_intersect_key($invoice, array_flip(['taxable', 'cgst', 'sgst', 'igst', 'tax', 'total']))),
            ])->values(),
        ]);
    }

    public function consolidated(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('reports.consolidated.view'), 403);

        $period = in_array($request->query('period'), ['today', 'week'], true) ? $request->query('period') : 'month';
        $today = Carbon::today();

        [$from, $to] = match ($period) {
            'today' => [$today->copy(), $today->copy()],
            'week' => [$today->copy()->startOfWeek(), $today->copy()],
            default => [$today->copy()->startOfMonth(), $today->copy()],
        };

        $this->branchContext->bypass();

        return response()->json(['period' => $period, ...$this->salesPayload($from, $to)]);
    }

    /** @return array<string, mixed> */
    private function salesPayload(Carbon $from, Carbon $to): array
    {
        $report = $this->reportService->reportFor($from, $to);
        $insights = $this->salesInsightsService->forRange($from, $to);

        return [
            'from' => $from->format('Y-m-d'),
            'to' => $to->format('Y-m-d'),
            'total_revenue' => (float) $report['totalRevenue'],
            'bill_count' => $report['billCount'],
            'unique_clients' => $insights['uniqueClients'],
            'avg_bill_value' => (float) $insights['avgBillValue'],
            'gst_collected' => (float) $insights['gstCollected'],
            'discounts_given' => (float) $insights['discountsGiven'],
            'refund_total' => (float) $insights['refundTotal'],
            'expense_total' => (float) $insights['expenseTotal'],
            'net_amount' => (float) $insights['netAmount'],
            'revenue_change' => $insights['revenueChange'],
            'payment_mix' => array_map(fn (array $row): array => ['method' => $row['method'], 'amount' => (float) $row['amount']], $report['paymentMix']),
            'top_services' => array_map(fn (array $row): array => ['name' => $row['name'], 'amount' => (float) $row['amount']], $report['topServices']),
            'staff_performance' => array_map(fn (array $row): array => ['name' => $row['name'], 'services' => $row['services'], 'revenue' => (float) $row['revenue']], $report['staffPerformance']),
            'expenses_by_category' => array_map(fn (array $row): array => ['name' => $row['name'], 'amount' => (float) $row['amount']], $insights['expensesByCategory']),
            'daily' => array_map(fn (array $day): array => [
                'label' => $day['label'],
                'amount' => (float) $day['amount'],
                'footfall' => $day['footfall'],
            ], $insights['dailyRevenue']),
        ];
    }

    /**
     * @param  array<string, string|float>  $values
     * @return array<string, float>
     */
    private function floats(array $values): array
    {
        return array_map(fn (string|float $value): float => (float) $value, $values);
    }
}

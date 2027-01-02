<?php

namespace App\Repositories\Eloquent;

use App\Models\Bill;
use App\Models\BillPayment;
use App\Models\BillRefund;
use App\Repositories\Contracts\BillRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

class BillRepository implements BillRepositoryInterface
{
    public function __construct(private Bill $model) {}

    public function findById(int $id): ?Bill
    {
        return $this->model->find($id);
    }

    /**
     * Locks the highest existing bill number for this tenant, branch, and
     * financial year so concurrent bill creation cannot allocate the same
     * sequential number twice. Must be called from within a transaction.
     */
    public function nextBillNumber(int $tenantId, int $branchId, string $financialYear): int
    {
        $lastNumber = DB::table('bills')
            ->where('tenant_id', $tenantId)
            ->where('branch_id', $branchId)
            ->where('financial_year', $financialYear)
            ->orderByDesc('bill_number')
            ->lockForUpdate()
            ->value('bill_number');

        return ($lastNumber ?? 0) + 1;
    }

    /** @return Collection<int, Bill> */
    public function search(string $fromDate, string $toDate, ?string $clientName, ?string $clientPhone): Collection
    {
        return $this->model->whereDate('created_at', '>=', $fromDate)
            ->whereDate('created_at', '<=', $toDate)
            ->when($clientName, fn (Builder $query, string $clientName) => $query->whereHas(
                'client',
                fn (Builder $clientQuery) => $clientQuery->whereRaw('LOWER(name) LIKE ?', ['%'.strtolower($clientName).'%'])
            ))
            ->when($clientPhone, fn (Builder $query, string $clientPhone) => $query->whereHas(
                'client',
                fn (Builder $clientQuery) => $clientQuery->where('phone', 'LIKE', '%'.$clientPhone.'%')
            ))
            ->with(['client', 'payments', 'createdBy'])
            ->orderBy('bill_number')
            ->get();
    }

    public function paginateFiltered(string $fromDate, string $toDate, ?string $search, ?string $status, int $perPage): LengthAwarePaginator
    {
        return $this->filtered($fromDate, $toDate, $search, $status)
            ->with(['client', 'payments', 'createdBy'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /** @return array{count: int, total: float, paid: float, due: float} */
    public function summaryFiltered(string $fromDate, string $toDate, ?string $search, ?string $status): array
    {
        $row = $this->filtered($fromDate, $toDate, $search, $status)
            ->where('status', '!=', Bill::StatusVoid)
            ->selectRaw('COUNT(*) as bill_count, COALESCE(SUM(total), 0) as total_sum, COALESCE(SUM(amount_paid), 0) as paid_sum')
            ->toBase()
            ->first();

        $total = (float) $row->total_sum;
        $paid = (float) $row->paid_sum;

        return [
            'count' => (int) $row->bill_count,
            'total' => $total,
            'paid' => $paid,
            'due' => round(max($total - $paid, 0), 2),
        ];
    }

    /** @return Builder<Bill> */
    private function filtered(string $fromDate, string $toDate, ?string $search, ?string $status): Builder
    {
        return $this->model->newQuery()
            ->whereDate('created_at', '>=', $fromDate)
            ->whereDate('created_at', '<=', $toDate)
            ->when($status, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($search, fn (Builder $query, string $search) => $query->where(function (Builder $query) use ($search): void {
                $needle = '%'.strtolower($search).'%';

                $query->whereHas('client', fn (Builder $client) => $client
                    ->whereRaw('LOWER(name) LIKE ?', [$needle])
                    ->orWhere('phone', 'LIKE', "%{$search}%"));

                if (ctype_digit($search)) {
                    $query->orWhere('bill_number', (int) $search);
                }
            }));
    }

    /** @return Collection<int, Bill> */
    public function forDateRange(Carbon $from, Carbon $to): Collection
    {
        return $this->model->where('status', '!=', Bill::StatusVoid)
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->with(['lineItems.service', 'lineItems.comboService', 'lineItems.staffProfile', 'lineItems.referredByStaffProfile', 'payments'])
            ->get();
    }

    /** @return Collection<int, Bill> */
    public function forGstReport(Carbon $from, Carbon $to): Collection
    {
        return $this->model->where('status', '!=', Bill::StatusVoid)
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->with(['client', 'branch', 'lineItems'])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    public function inclusiveForRateCorrection(?Carbon $from, ?Carbon $to): LazyCollection
    {
        return $this->model->where('status', '!=', Bill::StatusVoid)
            ->where('prices_include_gst', true)
            ->when($from, fn ($query) => $query->where('created_at', '>=', $from->copy()->startOfDay()))
            ->when($to, fn ($query) => $query->where('created_at', '<=', $to->copy()->endOfDay()))
            ->with('lineItems')
            ->lazyById();
    }

    public function totalForDate(Carbon $date): string
    {
        return (string) $this->model->where('status', '!=', Bill::StatusVoid)
            ->whereDate('created_at', $date)
            ->sum('total');
    }

    /** @return Collection<int, BillPayment> */
    public function paymentsBetween(Carbon $from, Carbon $to): Collection
    {
        return BillPayment::query()
            ->whereHas('bill', fn (Builder $query) => $query->where('status', '!=', Bill::StatusVoid))
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->with(['bill.client', 'bill.branch'])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    /** @return Collection<int, BillRefund> */
    public function refundsBetween(Carbon $from, Carbon $to): Collection
    {
        return BillRefund::query()
            ->whereHas('bill', fn (Builder $query) => $query->where('status', '!=', Bill::StatusVoid))
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->with(['bill.client', 'bill.branch'])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    /** @return array<string, string> */
    public function paymentTotalsByMethodBefore(Carbon $date): array
    {
        return $this->totalsByMethod(BillPayment::query(), $date);
    }

    /** @return array<string, string> */
    public function refundTotalsByMethodBefore(Carbon $date): array
    {
        return $this->totalsByMethod(BillRefund::query(), $date);
    }

    /**
     * @param  Builder<BillPayment>|Builder<BillRefund>  $query
     * @return array<string, string>
     */
    private function totalsByMethod(Builder $query, Carbon $date): array
    {
        return $query
            ->whereHas('bill', fn (Builder $billQuery) => $billQuery->where('status', '!=', Bill::StatusVoid))
            ->where('created_at', '<', $date->copy()->startOfDay())
            ->selectRaw('method, SUM(amount) as total')
            ->groupBy('method')
            ->pluck('total', 'method')
            ->map(fn ($total): string => number_format((float) $total, 2, '.', ''))
            ->all();
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): Bill
    {
        return $this->model->create($data);
    }

    /** @param array<string, mixed> $data */
    public function update(Bill $bill, array $data): Bill
    {
        $bill->update($data);

        return $bill;
    }

    public function findByInvoiceNumber(string $number): ?Bill
    {
        $number = trim($number);

        if (str_contains($number, '/')) {
            $issued = $this->model->where('invoice_number', strtoupper($number))->first();

            if ($issued) {
                return $issued;
            }
        }

        if (preg_match('#^[^/]+/([^/]+)/(\d+)$#', $number, $matches) === 1) {
            $financialYear = strlen($matches[1]) === 5 ? "20{$matches[1]}" : $matches[1];

            return $this->model->where('financial_year', $financialYear)
                ->where('bill_number', (int) $matches[2])
                ->first();
        }

        if (ctype_digit($number) === false) {
            return null;
        }

        return $this->model->where('bill_number', (int) $number)
            ->orderByDesc('financial_year')
            ->first();
    }

    /** @return Collection<int, Bill> */
    public function getAttachableToEngagement(int $limit = 100): Collection
    {
        return $this->model->whereNull('bridal_engagement_id')
            ->where('status', '!=', Bill::StatusVoid)
            ->with('client')
            ->latest('id')
            ->limit($limit)
            ->get();
    }
}

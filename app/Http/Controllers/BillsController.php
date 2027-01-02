<?php

namespace App\Http\Controllers;

use App\Http\Requests\Billing\BackfillBillRequest;
use App\Http\Requests\Billing\GenerateBillFromAppointmentRequest;
use App\Http\Requests\Billing\PreviewBillRequest;
use App\Http\Requests\Billing\RecordPaymentRequest;
use App\Http\Requests\Billing\RefundBillRequest;
use App\Http\Requests\Billing\SettleQuickBillRequest;
use App\Http\Requests\Billing\UpdateBillNotesRequest;
use App\Http\Requests\Billing\UpdateBillRequest;
use App\Models\Appointment;
use App\Models\Bill;
use App\Models\BillPayment;
use App\Repositories\Contracts\BillRepositoryInterface;
use App\Repositories\Contracts\StaffProfileRepositoryInterface;
use App\Services\BillDraftService;
use App\Services\BillingService;
use App\Services\Formatter;
use App\Services\IncentiveService;
use App\Services\QuickBillService;
use App\Services\TenantContext;
use App\Services\TenantUrl;
use App\Services\XlsxWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BillsController extends Controller
{
    public function __construct(
        private BillRepositoryInterface $billRepository,
        private BillingService $billingService,
        private QuickBillService $quickBillService,
        private BillDraftService $billDraftService,
        private TenantUrl $tenantUrl,
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('billing.view'), 403);

        $fromDate = $request->query('from_date', now()->toDateString());
        $toDate = $request->query('to_date', now()->toDateString());
        $clientName = $request->query('client_name');
        $clientPhone = $request->query('client_phone');

        $bills = $this->billRepository->search($fromDate, $toDate, $clientName, $clientPhone);

        return view('admin.bills.index', [
            'bills' => $bills,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'clientName' => $clientName,
            'clientPhone' => $clientPhone,
            'drafts' => $request->user()->can('billing.create')
                ? $this->billDraftService->listForUser($request->user())
                : collect(),
        ]);
    }

    public function export(Request $request, XlsxWriter $xlsxWriter): BinaryFileResponse
    {
        abort_unless($request->user()->can('billing.view'), 403);

        $fromDate = $request->query('from_date', now()->toDateString());
        $toDate = $request->query('to_date', now()->toDateString());

        $bills = $this->billRepository->search(
            $fromDate,
            $toDate,
            $request->query('client_name'),
            $request->query('client_phone'),
        );

        $rows = $bills->map(fn (Bill $bill): array => [
            $bill->bill_number,
            $bill->client->name,
            $bill->client->phone,
            $bill->createdBy->name ?? '',
            $bill->created_at->format(Formatter::DateTimeFormat),
            (float) $bill->total,
            (float) $bill->amount_paid,
            ucfirst($bill->status),
        ])->all();

        $path = $xlsxWriter->build(
            'Bills',
            ['Bill #', 'Client', 'Mobile', 'Billed by', 'Date & time', 'Total', 'Paid', 'Status'],
            $rows,
        );

        return response()
            ->download($path, "bills-{$fromDate}-to-{$toDate}.xlsx")
            ->deleteFileAfterSend();
    }

    public function create(Request $request, StaffProfileRepositoryInterface $staffProfileRepository, TenantContext $tenantContext): View
    {
        abort_unless($request->user()->can('billing.create'), 403);

        $draft = null;

        if ($request->filled('draft')) {
            $draft = $this->billDraftService->findForUser($request->user(), (int) $request->query('draft'));

            abort_if($draft === null, 404);
        }

        return view('admin.bills.create', [
            'referrers' => $staffProfileRepository->getActive($request->user()->can('billing.assignOwner')),
            'draft' => $draft,
            'pricesIncludeGst' => (bool) $tenantContext->get()->gst_inclusive,
        ]);
    }

    public function backfillCreate(Request $request, StaffProfileRepositoryInterface $staffProfileRepository, TenantContext $tenantContext): View
    {
        abort_unless($request->user()->can('billing.backfill'), 403);

        return view('admin.bills.backfill', [
            'referrers' => $staffProfileRepository->getActive($request->user()->can('billing.assignOwner')),
            'pricesIncludeGst' => (bool) $tenantContext->get()->gst_inclusive,
        ]);
    }

    public function backfillStore(BackfillBillRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('billing.backfill'), 403);

        $data = $request->validated();
        $client = $this->quickBillService->resolveClient([
            'client_id' => $data['client_id'] ?? null,
            'name' => $data['client_name'] ?? null,
            'phone' => $data['client_phone'] ?? null,
            'gst_number' => $data['client_gst_number'] ?? null,
        ]);

        $billDate = Carbon::parse($data['bill_date'])->startOfDay();

        try {
            $bill = $this->billingService->createManualBill(
                $client->id,
                $request->user()->id,
                $data['items'],
                discountPercent: (float) ($data['discount_percent'] ?? 0),
                billDate: $billDate,
                discountAmount: isset($data['discount_amount']) ? (float) $data['discount_amount'] : null,
            );
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        $this->billingService->recordPayments($bill, [
            ['method' => $data['payment_method'], 'amount' => (float) $bill->total],
        ], $request->user()->id);

        return response()->json([
            'bill_id' => $bill->id,
            'bill_number' => $bill->bill_number,
            'total' => (float) $bill->total,
            'redirect' => $this->tenantUrl->route('bills.show', ['bill' => $bill]),
        ]);
    }

    public function generateFromAppointment(GenerateBillFromAppointmentRequest $request, string $subdomain, Appointment $appointment): RedirectResponse
    {
        abort_unless($request->user()->can('billing.create'), 403);

        try {
            $bill = $this->billingService->generateFromAppointment(
                $appointment,
                $request->user()->id,
                $request->validated()['manual_items'] ?? [],
            );
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['staff' => $exception->getMessage()]);
        }

        return redirect($this->tenantUrl->route('bills.show', ['bill' => $bill]))->with('status', 'Bill generated.');
    }

    public function preview(PreviewBillRequest $request): JsonResponse
    {
        abort_unless($request->user()->canAny(['billing.create', 'billing.backfill']), 403);

        $data = $request->validated();

        try {
            $totals = $this->quickBillService->preview(
                $data['items'],
                [
                    'client_id' => $data['client_id'] ?? null,
                    'phone' => $data['client_phone'] ?? null,
                    'gst_number' => $data['client_gst_number'] ?? null,
                ],
                (float) ($data['discount_percent'] ?? 0),
                isset($data['discount_amount']) ? (float) $data['discount_amount'] : null,
                isset($data['bill_date']) ? Carbon::parse($data['bill_date'])->startOfDay() : null,
            );
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json(Arr::only($totals, ['discount_amount', 'taxable_amount', 'cgst_amount', 'sgst_amount', 'igst_amount', 'total', 'membership']));
    }

    public function settle(SettleQuickBillRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('billing.create'), 403);

        $data = $request->validated();

        try {
            $bill = $this->quickBillService->createAndSettle(
                $data['items'],
                [
                    'client_id' => $data['client_id'] ?? null,
                    'name' => $data['client_name'] ?? null,
                    'phone' => $data['client_phone'] ?? null,
                    'gst_number' => $data['client_gst_number'] ?? null,
                ],
                $data['payment_method'],
                $request->user()->id,
                (float) ($data['discount_percent'] ?? 0),
                isset($data['discount_amount']) ? (float) $data['discount_amount'] : null,
                $data['notes'] ?? null,
            );
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        if (! empty($data['draft_id'])) {
            $this->billDraftService->discard($request->user(), (int) $data['draft_id']);
        }

        return response()->json([
            'bill_id' => $bill->id,
            'bill_number' => $bill->bill_number,
            'total' => (float) $bill->total,
            'redirect' => $this->tenantUrl->route('bills.show', ['bill' => $bill]),
        ]);
    }

    public function show(Request $request, string $subdomain, Bill $bill, IncentiveService $incentiveService): View
    {
        abort_unless($request->user()->can('billing.view'), 403);

        $bill->load(['lineItems.staffProfile', 'lineItems.referredByStaffProfile', 'payments', 'refunds', 'client', 'createdBy', 'branch', 'auditTrail.changedBy']);

        return view('admin.bills.show', [
            'bill' => $bill,
            'incentiveSplit' => $request->user()->can('incentives.view') ? $incentiveService->splitForBill($bill) : null,
        ]);
    }

    public function print(Request $request, string $subdomain, Bill $bill): View
    {
        abort_unless($request->user()->can('billing.view'), 403);

        $bill->load(['lineItems.service', 'client', 'tenant', 'createdBy', 'branch']);

        return view('admin.bills.print', ['bill' => $bill]);
    }

    public function recordPayment(RecordPaymentRequest $request, string $subdomain, Bill $bill): RedirectResponse
    {
        abort_unless($request->user()->can('billing.create'), 403);

        $this->billingService->recordPayments($bill, $request->validated()['payments'], $request->user()->id);

        return redirect($this->tenantUrl->route('bills.show', ['bill' => $bill]))->with('status', 'Payment recorded.');
    }

    public function refund(RefundBillRequest $request, string $subdomain, Bill $bill): RedirectResponse
    {
        abort_unless($request->user()->can('billing.edit'), 403);

        $data = $request->validated();

        try {
            $this->billingService->refund($bill, $data['amount'], $data['reason'], $request->user()->id, $data['method'] ?? BillPayment::MethodCash);
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['amount' => $exception->getMessage()]);
        }

        return redirect($this->tenantUrl->route('bills.show', ['bill' => $bill]))->with('status', 'Refund recorded.');
    }

    public function updateNotes(UpdateBillNotesRequest $request, string $subdomain, Bill $bill): RedirectResponse
    {
        abort_unless($request->user()->can('billing.edit'), 403);

        $this->billRepository->update($bill, ['notes' => $request->validated()['notes'] ?? null]);

        return redirect($this->tenantUrl->route('bills.show', ['bill' => $bill]))->with('status', 'Note saved.');
    }

    public function edit(Request $request, string $subdomain, Bill $bill, StaffProfileRepositoryInterface $staffProfileRepository): View
    {
        abort_unless($request->user()->can('billing.editBill'), 403);
        abort_if($bill->status === Bill::StatusVoid, 403, 'A cancelled bill cannot be edited.');

        $bill->load(['client', 'lineItems.service.staff', 'lineItems.service.comboItems.component.staff']);
        $activeStaff = $staffProfileRepository->getActive($request->user()->can('billing.assignOwner'));

        $servicingOptions = $bill->lineItems->mapWithKeys(fn ($lineItem) => [
            $lineItem->id => ((! $lineItem->service?->is_combo && $lineItem->service?->restrict_staff ? $lineItem->service->staff : null) ?? $activeStaff)
                ->filter(fn ($member) => $member->is_active || $member->id === $lineItem->staff_profile_id)
                ->values(),
        ]);

        $hiddenReferrerLineIds = $bill->lineItems
            ->whereNotNull('combo_group')
            ->groupBy('combo_group')
            ->flatMap(fn ($group) => $group->slice(1)->pluck('id'))
            ->all();

        return view('admin.bills.edit', [
            'bill' => $bill,
            'servicingOptions' => $servicingOptions,
            'hiddenReferrerLineIds' => $hiddenReferrerLineIds,
            'referrers' => $activeStaff,
        ]);
    }

    public function update(UpdateBillRequest $request, string $subdomain, Bill $bill): RedirectResponse
    {
        abort_unless($request->user()->can('billing.editBill'), 403);
        abort_if($bill->status === Bill::StatusVoid, 403, 'A cancelled bill cannot be edited.');

        $data = $request->validated();
        $client = $this->quickBillService->resolveClient([
            'client_id' => $data['client_id'] ?? null,
            'name' => $data['client_name'] ?? null,
            'phone' => $data['client_phone'] ?? null,
            'gst_number' => $data['client_gst_number'] ?? null,
        ]);
        $billDate = isset($data['bill_date']) ? Carbon::parse($data['bill_date'])->setTimeFrom($bill->created_at) : null;

        try {
            $this->billingService->editBill($bill, $client->id, $data['notes'] ?? null, $billDate, $request->user()->id, $data['items'] ?? [], $data['combo_split'] ?? []);
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors([($data['combo_split'] ?? []) !== [] ? 'combo_split' : 'bill_date' => $exception->getMessage()])->withInput();
        }

        return redirect($this->tenantUrl->route('bills.show', ['bill' => $bill]))->with('status', 'Bill updated.');
    }

    public function cancel(Request $request, string $subdomain, Bill $bill): RedirectResponse
    {
        abort_unless($request->user()->can('billing.cancel'), 403);
        abort_if($bill->status === Bill::StatusVoid, 403, 'This bill is already cancelled.');

        $this->billingService->cancel($bill, $request->user()->id);

        return redirect($this->tenantUrl->route('bills.show', ['bill' => $bill]))->with('status', 'Bill cancelled.');
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Billing\ListBillsRequest;
use App\Http\Requests\Api\V1\Billing\StoreBillRequest;
use App\Http\Requests\Api\V1\Billing\UpdateApiBillRequest;
use App\Http\Requests\Billing\BackfillBillRequest;
use App\Http\Requests\Billing\RecordPaymentRequest;
use App\Http\Requests\Billing\RefundBillRequest;
use App\Http\Requests\Billing\UpdateBillNotesRequest;
use App\Http\Resources\Api\V1\Billing\BillResource;
use App\Http\Resources\Api\V1\Billing\BillSummaryResource;
use App\Models\Bill;
use App\Models\BillPayment;
use App\Repositories\Contracts\BillRepositoryInterface;
use App\Services\BillDraftService;
use App\Services\BillingService;
use App\Services\BillReceiptTextBuilder;
use App\Services\QuickBillService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

class BillsController extends Controller
{
    public function __construct(
        private BillRepositoryInterface $billRepository,
        private BillingService $billingService,
        private QuickBillService $quickBillService,
        private BillDraftService $billDraftService,
    ) {}

    public function index(ListBillsRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('billing.view'), 403);

        $fromDate = $request->input('from_date', now()->toDateString());
        $toDate = $request->input('to_date', now()->toDateString());
        $search = $request->input('search');
        $status = $request->input('status');

        $bills = $this->billRepository->paginateFiltered($fromDate, $toDate, $search, $status, (int) $request->input('per_page', 20));

        return response()->json([
            'data' => BillSummaryResource::collection($bills->getCollection()),
            'meta' => [
                'current_page' => $bills->currentPage(),
                'last_page' => $bills->lastPage(),
                'total' => $bills->total(),
            ],
            'summary' => $this->billRepository->summaryFiltered($fromDate, $toDate, $search, $status),
        ]);
    }

    public function show(Request $request, string $tenantKey, int $billId): BillResource
    {
        abort_unless($request->user()->can('billing.view'), 403);
        $bill = $this->findBill($billId);

        return new BillResource($this->loadDetail($bill));
    }

    public function receipt(Request $request, string $tenantKey, int $billId, BillReceiptTextBuilder $builder): JsonResponse
    {
        abort_unless($request->user()->can('billing.view'), 403);
        $bill = $this->findBill($billId);

        return response()->json(['data' => ['text' => $builder->build($bill)]]);
    }

    public function store(StoreBillRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('billing.create'), 403);

        $data = $request->validated();

        try {
            $bill = $this->quickBillService->createWithPayments(
                $data['items'],
                $this->clientDetails($data),
                $data['payments'] ?? [],
                $request->user()->id,
                (float) ($data['discount_percent'] ?? 0),
                isset($data['discount_amount']) ? (float) $data['discount_amount'] : null,
                $data['notes'] ?? null,
            );
        } catch (InvalidArgumentException $exception) {
            return $this->unprocessable($exception->getMessage(), 'items');
        }

        if (! empty($data['draft_id'])) {
            $this->billDraftService->discard($request->user(), (int) $data['draft_id']);
        }

        return (new BillResource($this->loadDetail($bill)))->response()->setStatusCode(201);
    }

    public function backfill(BackfillBillRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('billing.backfill'), 403);

        $data = $request->validated();
        $client = $this->quickBillService->resolveClient($this->clientDetails($data));

        try {
            $bill = $this->billingService->createManualBill(
                $client->id,
                $request->user()->id,
                $data['items'],
                discountPercent: (float) ($data['discount_percent'] ?? 0),
                billDate: Carbon::parse($data['bill_date'])->startOfDay(),
                discountAmount: isset($data['discount_amount']) ? (float) $data['discount_amount'] : null,
            );
        } catch (InvalidArgumentException $exception) {
            return $this->unprocessable($exception->getMessage(), 'items');
        }

        $this->billingService->recordPayments($bill, [
            ['method' => $data['payment_method'], 'amount' => (float) $bill->total],
        ], $request->user()->id);

        return (new BillResource($this->loadDetail($bill)))->response()->setStatusCode(201);
    }

    public function recordPayment(RecordPaymentRequest $request, string $tenantKey, int $billId): JsonResponse|BillResource
    {
        abort_unless($request->user()->can('billing.create'), 403);
        $bill = $this->findBill($billId);

        try {
            $bill = $this->billingService->recordPaymentsWithinBalance($bill, $request->validated()['payments'], $request->user()->id);
        } catch (InvalidArgumentException $exception) {
            return $this->unprocessable($exception->getMessage(), 'payments');
        }

        return new BillResource($this->loadDetail($bill));
    }

    public function refund(RefundBillRequest $request, string $tenantKey, int $billId): JsonResponse|BillResource
    {
        abort_unless($request->user()->can('billing.edit'), 403);
        $bill = $this->findBill($billId);

        $data = $request->validated();

        try {
            $bill = $this->billingService->refund($bill, (float) $data['amount'], $data['reason'], $request->user()->id, $data['method'] ?? BillPayment::MethodCash);
        } catch (InvalidArgumentException $exception) {
            return $this->unprocessable($exception->getMessage(), 'amount');
        }

        return new BillResource($this->loadDetail($bill));
    }

    public function updateNotes(UpdateBillNotesRequest $request, string $tenantKey, int $billId): BillResource
    {
        abort_unless($request->user()->can('billing.edit'), 403);
        $bill = $this->findBill($billId);

        $this->billRepository->update($bill, ['notes' => $request->validated()['notes'] ?? null]);

        return new BillResource($this->loadDetail($bill));
    }

    public function update(UpdateApiBillRequest $request, string $tenantKey, int $billId): JsonResponse|BillResource
    {
        abort_unless($request->user()->can('billing.editBill'), 403);
        $bill = $this->findBill($billId);
        abort_if($bill->status === Bill::StatusVoid, 403, 'A cancelled bill cannot be edited.');

        $data = $request->validated();
        $client = $this->quickBillService->resolveClient($this->clientDetails($data));
        $billDate = isset($data['bill_date']) ? Carbon::parse($data['bill_date'])->setTimeFrom($bill->created_at) : null;

        try {
            $this->billingService->editBill($bill, $client->id, $data['notes'] ?? null, $billDate, $request->user()->id, $data['items'] ?? [], $data['combo_split'] ?? []);
        } catch (InvalidArgumentException $exception) {
            return $this->unprocessable($exception->getMessage(), ($data['combo_split'] ?? []) !== [] ? 'combo_split' : 'bill_date');
        }

        return new BillResource($this->loadDetail($bill));
    }

    public function cancel(Request $request, string $tenantKey, int $billId): BillResource
    {
        abort_unless($request->user()->can('billing.cancel'), 403);
        $bill = $this->findBill($billId);
        abort_if($bill->status === Bill::StatusVoid, 403, 'This bill is already cancelled.');

        $this->billingService->cancel($bill, $request->user()->id);

        return new BillResource($this->loadDetail($bill));
    }

    private function findBill(int $billId): Bill
    {
        $bill = $this->billRepository->findById($billId);

        abort_if($bill === null, 404);

        return $bill;
    }

    private function loadDetail(Bill $bill): Bill
    {
        return $bill->fresh()->load(['lineItems.staffProfile', 'lineItems.referredByStaffProfile', 'payments', 'refunds', 'client', 'createdBy', 'branch', 'auditTrail.changedBy']);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{client_id: int|null, name: string|null, phone: string|null, gst_number: string|null}
     */
    private function clientDetails(array $data): array
    {
        return [
            'client_id' => $data['client_id'] ?? null,
            'name' => $data['client_name'] ?? null,
            'phone' => $data['client_phone'] ?? null,
            'gst_number' => $data['client_gst_number'] ?? null,
        ];
    }

    private function unprocessable(string $message, string $field): JsonResponse
    {
        return response()->json(['message' => $message, 'errors' => [$field => [$message]]], 422);
    }
}

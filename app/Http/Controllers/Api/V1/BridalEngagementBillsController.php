<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\BridalEngagements\AttachBridalEngagementBillRequest;
use App\Http\Requests\BridalEngagements\CreateBridalEngagementBillRequest;
use App\Models\Bill;
use App\Models\BridalEngagement;
use App\Repositories\Contracts\BillRepositoryInterface;
use App\Repositories\Contracts\BridalEngagementRepositoryInterface;
use App\Services\BridalEngagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

class BridalEngagementBillsController extends Controller
{
    public function __construct(
        private BridalEngagementService $bridalEngagementService,
        private BillRepositoryInterface $billRepository,
        private BridalEngagementRepositoryInterface $bridalEngagementRepository,
    ) {}

    public function lookup(Request $request, string $subdomain, string $bridalEngagement): JsonResponse
    {
        abort_unless($request->user()->can('billing.create'), 403);
        $bridalEngagement = $this->resolveEngagement($bridalEngagement);

        $bill = $this->bridalEngagementService->findBillByNumber((string) $request->query('number', ''));

        if ($bill === null) {
            return response()->json(['message' => 'No bill found with that number.'], 404);
        }

        $bill->load(['client', 'branch']);

        $unavailableReason = match (true) {
            $bill->status === Bill::StatusVoid => 'This bill is void and cannot be attached.',
            $bill->bridal_engagement_id === $bridalEngagement->id => 'This bill is already attached to this event.',
            $bill->bridal_engagement_id !== null => 'This bill is already attached to another event.',
            default => null,
        };

        return response()->json(['data' => [
            'id' => $bill->id,
            'invoice_number' => $bill->invoiceNumber(),
            'client' => $bill->client?->name,
            'date' => $bill->created_at->toDateString(),
            'total' => (float) $bill->total,
            'paid' => (float) $bill->amount_paid,
            'status' => $bill->status,
            'unavailable_reason' => $unavailableReason,
        ]]);
    }

    public function store(CreateBridalEngagementBillRequest $request, string $subdomain, string $bridalEngagement): JsonResponse
    {
        abort_unless($request->user()->can('billing.create'), 403);
        $bridalEngagement = $this->resolveEngagement($bridalEngagement);

        $data = $request->validated();

        try {
            $bill = $this->bridalEngagementService->createBill(
                $bridalEngagement,
                $request->user()->id,
                Carbon::parse($data['bill_date'])->startOfDay(),
                (float) $data['amount'],
                $data['payment_method'],
                $data['staff'] ?? [],
            );
        } catch (InvalidArgumentException $exception) {
            return $this->unprocessable('bill', $exception->getMessage());
        }

        return response()->json(['data' => $this->billPayload($bill)], 201);
    }

    public function attach(AttachBridalEngagementBillRequest $request, string $subdomain, string $bridalEngagement): JsonResponse
    {
        abort_unless($request->user()->can('billing.create'), 403);
        $bridalEngagement = $this->resolveEngagement($bridalEngagement);

        $bill = $this->billRepository->findById($request->validated()['bill_id']);

        abort_if($bill === null, 404);

        try {
            $bill = $this->bridalEngagementService->attachBill($bridalEngagement, $bill);
        } catch (InvalidArgumentException $exception) {
            return $this->unprocessable('bill_id', $exception->getMessage());
        }

        return response()->json(['data' => $this->billPayload($bill)]);
    }

    public function detach(Request $request, string $subdomain, string $bridalEngagement, string $bill): JsonResponse
    {
        abort_unless($request->user()->can('billing.create'), 403);
        $bridalEngagement = $this->resolveEngagement($bridalEngagement);

        $bill = $this->billRepository->findById((int) $bill);

        abort_if($bill === null, 404);

        try {
            $this->bridalEngagementService->detachBill($bridalEngagement, $bill);
        } catch (InvalidArgumentException $exception) {
            return $this->unprocessable('bill', $exception->getMessage());
        }

        return response()->json(['message' => 'Bill detached.']);
    }

    private function resolveEngagement(string $id): BridalEngagement
    {
        $engagement = $this->bridalEngagementRepository->findById((int) $id);

        abort_if($engagement === null, 404);

        return $engagement;
    }

    /** @return array<string, mixed> */
    private function billPayload(Bill $bill): array
    {
        return [
            'id' => $bill->id,
            'invoice_number' => $bill->invoiceNumber(),
            'status' => $bill->status,
            'total' => (float) $bill->total,
            'amount_paid' => (float) $bill->amount_paid,
            'bridal_engagement_id' => $bill->bridal_engagement_id,
        ];
    }

    private function unprocessable(string $field, string $message): JsonResponse
    {
        return response()->json(['message' => $message, 'errors' => [$field => [$message]]], 422);
    }
}

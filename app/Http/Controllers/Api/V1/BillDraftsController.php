<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Billing\SaveBillDraftRequest;
use App\Models\BillDraft;
use App\Services\BillDraftService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BillDraftsController extends Controller
{
    public function __construct(private BillDraftService $billDraftService) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('billing.create'), 403);

        return response()->json([
            'data' => $this->billDraftService->listForUser($request->user())->map(fn (BillDraft $draft): array => $this->present($draft, false))->values(),
        ]);
    }

    public function show(Request $request, string $tenantKey, int $draftId): JsonResponse
    {
        abort_unless($request->user()->can('billing.create'), 403);

        $draft = $this->billDraftService->findForUser($request->user(), $draftId);

        abort_if($draft === null, 404);

        return response()->json(['data' => $this->present($draft, true)]);
    }

    public function store(SaveBillDraftRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('billing.create'), 403);

        $draft = $this->billDraftService->save($request->user(), $request->validated());

        return response()->json(['data' => $this->present($draft, true)], 201);
    }

    public function update(SaveBillDraftRequest $request, string $tenantKey, int $draftId): JsonResponse
    {
        abort_unless($request->user()->can('billing.create'), 403);

        $draft = $this->billDraftService->save($request->user(), $request->validated(), $draftId);

        abort_if($draft === null, 404);

        return response()->json(['data' => $this->present($draft, true)]);
    }

    public function destroy(Request $request, string $tenantKey, int $draftId): JsonResponse
    {
        abort_unless($request->user()->can('billing.create'), 403);

        abort_unless($this->billDraftService->discard($request->user(), $draftId), 404);

        return response()->json(['message' => 'Draft discarded.']);
    }

    /** @return array<string, mixed> */
    private function present(BillDraft $draft, bool $withPayload): array
    {
        return [
            'id' => $draft->id,
            'client_name' => $draft->client_name,
            'client_phone' => $draft->client_phone,
            'item_count' => $draft->item_count,
            'total' => (float) $draft->total,
            'updated_at' => $draft->updated_at?->toIso8601String(),
            ...($withPayload ? ['payload' => $draft->payload] : []),
        ];
    }
}

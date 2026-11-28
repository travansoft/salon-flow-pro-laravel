<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\BridalEngagements\StoreBridalEngagementRequest;
use App\Http\Requests\BridalEngagements\UpdateBridalEngagementRequest;
use App\Http\Resources\Api\V1\BridalEngagementResource;
use App\Models\Bill;
use App\Models\BridalEngagement;
use App\Repositories\Contracts\BridalEngagementRepositoryInterface;
use App\Repositories\Contracts\StaffProfileRepositoryInterface;
use App\Services\BridalEngagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BridalEngagementsController extends Controller
{
    public function __construct(
        private BridalEngagementRepositoryInterface $bridalEngagementRepository,
        private StaffProfileRepositoryInterface $staffProfileRepository,
        private BridalEngagementService $bridalEngagementService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('appointments.view'), 403);

        $scope = in_array($request->query('scope'), ['upcoming', 'past', 'all'], true) ? $request->query('scope') : 'upcoming';
        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);

        $page = $this->bridalEngagementRepository->paginateByScope($scope, $perPage);

        return response()->json([
            'data' => BridalEngagementResource::collection($page->getCollection())->resolve($request),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
            ],
        ]);
    }

    public function show(Request $request, string $subdomain, string $bridalEngagement): JsonResponse
    {
        abort_unless($request->user()->can('appointments.view'), 403);

        return response()->json($this->detail($request, $this->resolveEngagement($bridalEngagement)));
    }

    public function store(StoreBridalEngagementRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('appointments.create'), 403);

        $engagement = $this->bridalEngagementService->createEngagement($request->validated());

        return response()->json($this->detail($request, $engagement), 201);
    }

    public function update(UpdateBridalEngagementRequest $request, string $subdomain, string $bridalEngagement): JsonResponse
    {
        abort_unless($request->user()->can('appointments.edit'), 403);

        $engagement = $this->bridalEngagementService->updateEngagement($this->resolveEngagement($bridalEngagement), $request->validated());

        return response()->json($this->detail($request, $engagement));
    }

    public function destroy(Request $request, string $subdomain, string $bridalEngagement): JsonResponse
    {
        abort_unless($request->user()->can('appointments.delete'), 403);

        $this->bridalEngagementService->deleteEngagement($this->resolveEngagement($bridalEngagement));

        return response()->json(['message' => 'Event deleted.']);
    }

    private function resolveEngagement(string $id): BridalEngagement
    {
        $engagement = $this->bridalEngagementRepository->findById((int) $id);

        abort_if($engagement === null, 404);

        return $engagement;
    }

    /** @return array<string, mixed> */
    private function detail(Request $request, BridalEngagement $engagement): array
    {
        $engagement->load(['client', 'bills.client', 'bills.branch']);

        return [
            'data' => (new BridalEngagementResource($engagement))->resolve($request) + [
                'bills' => $engagement->bills->map(fn (Bill $bill): array => [
                    'id' => $bill->id,
                    'invoice_number' => $bill->invoiceNumber(),
                    'date' => $bill->created_at->toDateString(),
                    'status' => $bill->status,
                    'total' => (float) $bill->total,
                    'amount_paid' => (float) $bill->amount_paid,
                ])->values(),
            ],
            'summary' => collect($this->bridalEngagementService->summarize($engagement))
                ->map(fn (string $amount): float => (float) $amount)
                ->all(),
            'staff_profiles' => $this->staffProfileRepository->getActive()
                ->map(fn ($staff): array => ['id' => $staff->id, 'name' => $staff->name])
                ->values(),
        ];
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Incentive\StoreIncentiveSlabRequest;
use App\Http\Requests\Incentive\UpdateIncentiveSettingsRequest;
use App\Http\Requests\Incentive\UpdateIncentiveSlabRequest;
use App\Models\IncentiveSlab;
use App\Services\IncentiveService;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IncentiveSettingsController extends Controller
{
    public function __construct(
        private IncentiveService $incentiveService,
        private TenantContext $tenantContext,
    ) {}

    public function show(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('incentives.edit'), 403);

        return response()->json($this->payload());
    }

    public function update(UpdateIncentiveSettingsRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('incentives.edit'), 403);

        $this->incentiveService->updateSettings($request->validated());

        return response()->json($this->payload());
    }

    public function storeSlab(StoreIncentiveSlabRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('incentives.create'), 403);

        $slab = $this->incentiveService->createSlab([
            ...$request->validated(),
            'tenant_id' => $this->tenantContext->get()->id,
        ]);

        return response()->json(['data' => $this->slabRow($slab->refresh())], 201);
    }

    public function updateSlab(UpdateIncentiveSlabRequest $request, string $subdomain, IncentiveSlab $incentiveSlab): JsonResponse
    {
        abort_unless($request->user()->can('incentives.edit'), 403);

        $slab = $this->incentiveService->updateSlab($incentiveSlab, $request->validated());

        return response()->json(['data' => $this->slabRow($slab)]);
    }

    public function destroySlab(Request $request, string $subdomain, IncentiveSlab $incentiveSlab): JsonResponse
    {
        abort_unless($request->user()->can('incentives.delete'), 403);

        $this->incentiveService->deleteSlab($incentiveSlab);

        return response()->json(['message' => 'Slab removed.']);
    }

    /** @return array<string, mixed> */
    private function payload(): array
    {
        $settings = $this->incentiveService->getSettings();

        return [
            'settings' => [
                'servicing_share_percent' => (float) $settings->servicing_share_percent,
                'referring_share_percent' => (float) $settings->referring_share_percent,
                'product_incentive_percent' => (float) $settings->product_incentive_percent,
            ],
            'slabs' => $this->incentiveService->getSlabs()->map(fn (IncentiveSlab $slab): array => $this->slabRow($slab))->values(),
        ];
    }

    /** @return array{id: int, min_achievement_percent: float, incentive_percent: float} */
    private function slabRow(IncentiveSlab $slab): array
    {
        return [
            'id' => $slab->id,
            'min_achievement_percent' => (float) $slab->min_achievement_percent,
            'incentive_percent' => (float) $slab->incentive_percent,
        ];
    }
}

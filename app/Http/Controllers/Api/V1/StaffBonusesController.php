<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Incentive\StaffBonusFilterRequest;
use App\Http\Requests\Incentive\StoreStaffBonusRequest;
use App\Http\Requests\Incentive\UpdateStaffBonusRequest;
use App\Http\Resources\Api\V1\StaffBonusResource;
use App\Models\StaffIncentive;
use App\Repositories\Contracts\StaffIncentiveRepositoryInterface;
use App\Services\BranchContext;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StaffBonusesController extends Controller
{
    public function __construct(
        private StaffIncentiveRepositoryInterface $staffIncentiveRepository,
        private TenantContext $tenantContext,
        private BranchContext $branchContext,
    ) {}

    public function index(StaffBonusFilterRequest $request): JsonResponse
    {
        $user = $request->user();

        abort_unless($user->can('incentives.view'), 403);

        $canSeeEveryone = $user->can('incentives.create') || $user->can('incentives.edit');
        $staffProfileId = $request->staffProfileId();

        if (! $canSeeEveryone) {
            abort_unless($user->staffProfile !== null, 403);

            $staffProfileId = $user->staffProfile->id;
        }

        $month = $request->month();
        $bonuses = $this->staffIncentiveRepository->getListBetweenDates(
            $month->copy()->startOfMonth(),
            $month->copy()->endOfMonth(),
            $staffProfileId,
        )->load('staffProfile');

        return response()->json([
            'month' => $month->format('Y-m'),
            'data' => StaffBonusResource::collection($bonuses)->resolve($request),
            'total' => (float) $bonuses->reduce(fn (string $carry, StaffIncentive $bonus) => bcadd($carry, (string) $bonus->amount, 2), '0.00'),
        ]);
    }

    public function store(StoreStaffBonusRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('incentives.create'), 403);

        $bonus = $this->staffIncentiveRepository->create([
            ...$request->validated(),
            'tenant_id' => $this->tenantContext->get()->id,
            'branch_id' => $this->branchContext->get()->id,
            'awarded_by' => $request->user()->id,
        ]);

        return (new StaffBonusResource($bonus->refresh()->load('staffProfile')))->response()->setStatusCode(201);
    }

    public function update(UpdateStaffBonusRequest $request, string $subdomain, StaffIncentive $staffBonus): StaffBonusResource
    {
        abort_unless($request->user()->can('incentives.edit'), 403);

        $bonus = $this->staffIncentiveRepository->update($staffBonus, $request->validated());

        return new StaffBonusResource($bonus->load('staffProfile'));
    }

    public function destroy(Request $request, string $subdomain, StaffIncentive $staffBonus): JsonResponse
    {
        abort_unless($request->user()->can('incentives.delete'), 403);

        $this->staffIncentiveRepository->delete($staffBonus);

        return response()->json(['message' => 'Bonus deleted.']);
    }
}

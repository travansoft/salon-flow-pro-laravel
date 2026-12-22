<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Memberships\StoreMembershipPlanRequest;
use App\Http\Requests\Memberships\UpdateMembershipPlanRequest;
use App\Models\MembershipPlan;
use App\Services\MembershipService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MembershipPlansController extends Controller
{
    public function __construct(private MembershipService $membershipService) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('memberships.view'), 403);

        return response()->json([
            'data' => $this->membershipService->plans()->map(fn (MembershipPlan $plan): array => $this->present($plan))->values(),
        ]);
    }

    public function store(StoreMembershipPlanRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('memberships.create'), 403);

        $plan = $this->membershipService->createPlan($this->withDefaults($request->validated()));

        return response()->json(['data' => $this->present($plan->refresh())], 201);
    }

    public function update(UpdateMembershipPlanRequest $request, string $tenantKey, int $planId): JsonResponse
    {
        abort_unless($request->user()->can('memberships.edit'), 403);

        $plan = $this->findPlan($planId);
        $plan = $this->membershipService->updatePlan($plan, $request->validated());

        return response()->json(['data' => $this->present($plan->refresh())]);
    }

    public function destroy(Request $request, string $tenantKey, int $planId): JsonResponse
    {
        abort_unless($request->user()->can('memberships.delete'), 403);

        $this->membershipService->deletePlan($this->findPlan($planId));

        return response()->json(['message' => 'Plan removed.']);
    }

    private function findPlan(int $planId): MembershipPlan
    {
        $plan = $this->membershipService->plans()->firstWhere('id', $planId);

        abort_if($plan === null, 404);

        return $plan;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function withDefaults(array $data): array
    {
        return [
            'applies_to_products' => false,
            'stackable' => false,
            'active' => true,
            ...$data,
        ];
    }

    /** @return array<string, mixed> */
    private function present(MembershipPlan $plan): array
    {
        return [
            'id' => $plan->id,
            'name' => $plan->name,
            'fee' => (float) $plan->fee,
            'duration_years' => (int) $plan->duration_years,
            'discount_percent' => (float) $plan->discount_percent,
            'applies_to_products' => (bool) $plan->applies_to_products,
            'stackable' => (bool) $plan->stackable,
            'active' => (bool) $plan->active,
        ];
    }
}

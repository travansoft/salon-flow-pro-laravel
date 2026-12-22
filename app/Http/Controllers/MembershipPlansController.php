<?php

namespace App\Http\Controllers;

use App\Http\Requests\Memberships\StoreMembershipPlanRequest;
use App\Http\Requests\Memberships\UpdateMembershipPlanRequest;
use App\Models\MembershipPlan;
use App\Services\MembershipService;
use App\Services\TenantUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MembershipPlansController extends Controller
{
    public function __construct(
        private MembershipService $membershipService,
        private TenantUrl $tenantUrl,
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('memberships.view'), 403);

        return view('admin.memberships.plans.index', ['plans' => $this->membershipService->plans()]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->can('memberships.create'), 403);

        return view('admin.memberships.plans.create');
    }

    public function store(StoreMembershipPlanRequest $request): RedirectResponse
    {
        abort_unless($request->user()->can('memberships.create'), 403);

        $this->membershipService->createPlan($this->withFlags($request->validated()));

        return redirect($this->tenantUrl->route('membershipPlans.index'))->with('status', 'Plan created.');
    }

    public function edit(Request $request, string $subdomain, MembershipPlan $membershipPlan): View
    {
        abort_unless($request->user()->can('memberships.edit'), 403);

        return view('admin.memberships.plans.edit', ['plan' => $membershipPlan]);
    }

    public function update(UpdateMembershipPlanRequest $request, string $subdomain, MembershipPlan $membershipPlan): RedirectResponse
    {
        abort_unless($request->user()->can('memberships.edit'), 403);

        $this->membershipService->updatePlan($membershipPlan, $this->withFlags($request->validated()));

        return redirect($this->tenantUrl->route('membershipPlans.index'))->with('status', 'Plan updated.');
    }

    public function destroy(Request $request, string $subdomain, MembershipPlan $membershipPlan): RedirectResponse
    {
        abort_unless($request->user()->can('memberships.delete'), 403);

        $this->membershipService->deletePlan($membershipPlan);

        return redirect($this->tenantUrl->route('membershipPlans.index'))->with('status', 'Plan removed.');
    }

    /**
     * Unchecked checkboxes are absent from a submitted form.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function withFlags(array $data): array
    {
        foreach (['applies_to_products', 'stackable', 'active'] as $flag) {
            $data[$flag] = (bool) ($data[$flag] ?? false);
        }

        return $data;
    }
}

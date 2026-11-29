<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\PlanFeature;
use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\StorePlanRequest;
use App\Http\Requests\SuperAdmin\UpdatePlanRequest;
use App\Models\Plan;
use App\Repositories\Contracts\PlanRepositoryInterface;
use App\Services\SuperAdmin\PlanService;
use App\Services\SuperAdminUrl;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PlansController extends Controller
{
    public function __construct(
        private PlanRepositoryInterface $planRepository,
        private PlanService $planService,
        private SuperAdminUrl $superAdminUrl,
    ) {}

    public function index(): View
    {
        $plans = $this->planRepository->getAll();

        return view('super-admin.plans.index', [
            'plans' => $plans,
            'tenantCounts' => $plans->mapWithKeys(fn (Plan $plan): array => [$plan->id => $this->planRepository->tenantCount($plan)]),
        ]);
    }

    public function create(): View
    {
        return view('super-admin.plans.create', ['plan' => null, 'features' => PlanFeature::cases()]);
    }

    public function store(StorePlanRequest $request): RedirectResponse
    {
        $this->planService->create($request->planData());

        return redirect($this->superAdminUrl->route('superAdmin.plans.index'))->with('status', 'Plan created.');
    }

    public function edit(Plan $plan): View
    {
        return view('super-admin.plans.edit', ['plan' => $plan, 'features' => PlanFeature::cases()]);
    }

    public function update(UpdatePlanRequest $request, Plan $plan): RedirectResponse
    {
        $this->planService->update($plan, $request->planData());

        return redirect($this->superAdminUrl->route('superAdmin.plans.index'))->with('status', 'Plan updated. Price changes apply to future payments only.');
    }

    public function toggle(Plan $plan): RedirectResponse
    {
        $updated = $this->planService->toggleActive($plan);

        return redirect($this->superAdminUrl->route('superAdmin.plans.index'))->with('status', $updated->is_active ? 'Plan enabled.' : 'Plan disabled.');
    }

    public function destroy(Plan $plan): RedirectResponse
    {
        try {
            $this->planService->delete($plan);
        } catch (DomainException $exception) {
            return redirect($this->superAdminUrl->route('superAdmin.plans.index'))->withErrors(['plan' => $exception->getMessage()]);
        }

        return redirect($this->superAdminUrl->route('superAdmin.plans.index'))->with('status', 'Plan deleted.');
    }
}

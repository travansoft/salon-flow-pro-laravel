<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\StoreTenantRequest;
use App\Http\Requests\SuperAdmin\UpdateTenantRequest;
use App\Models\Tenant;
use App\Repositories\Contracts\PlanRepositoryInterface;
use App\Repositories\Contracts\SubscriptionRepositoryInterface;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Services\LaunchOfferService;
use App\Services\PlanPricing;
use App\Services\SalonSubscriptionService;
use App\Services\SubscriptionService;
use App\Services\SuperAdmin\SuperAdminActivityLogger;
use App\Services\SuperAdmin\TenantService;
use App\Services\SuperAdminUrl;
use App\Services\TenantLimits;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TenantsController extends Controller
{
    private const SubscriptionFilters = ['expiring', 'trialing', 'active', 'past_due', 'locked', 'canceled', 'pending_verification'];

    public function __construct(
        private TenantRepositoryInterface $tenantRepository,
        private TenantService $tenantService,
        private TenantLimits $tenantLimits,
        private SuperAdminActivityLogger $activityLogger,
        private SuperAdminUrl $superAdminUrl,
        private PlanRepositoryInterface $planRepository,
        private SubscriptionRepositoryInterface $subscriptionRepository,
        private SubscriptionService $subscriptionService,
        private SalonSubscriptionService $salonSubscriptions,
        private PlanPricing $pricing,
        private LaunchOfferService $launchOffer,
    ) {}

    public function index(Request $request): View
    {
        $search = $request->query('search');
        $filter = $request->query('subscription');
        $filter = in_array($filter, self::SubscriptionFilters, true) ? $filter : null;
        $extra = $request->validate([
            'plan' => ['nullable', 'integer'],
            'signup_mode' => ['nullable', 'in:trial,pay_now'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'paid' => ['nullable', 'boolean'],
            'source' => ['nullable', 'string', 'max:80'],
        ]);
        $tenants = $this->tenantRepository->getFiltered($search ?: null, $filter, $extra);

        return view('super-admin.tenants.index', [
            'tenants' => $tenants,
            'launchOffer' => $this->launchOffer->summary(),
            'testSalonIds' => $this->launchOffer->testSalonIds(),
            'search' => $search,
            'filter' => $filter,
            'activeFilters' => $extra,
            'sources' => $this->tenantRepository->signupSources(),
            'validUntil' => $tenants->mapWithKeys(fn (Tenant $tenant): array => [$tenant->id => $this->subscriptionService->validUntil($tenant)]),
        ]);
    }

    public function create(): View
    {
        return view('super-admin.tenants.create', ['plans' => $this->planRepository->getActive()]);
    }

    public function store(StoreTenantRequest $request): RedirectResponse
    {
        $tenant = $this->tenantService->create($request->validated());

        $this->activityLogger->log('tenant.created', "Created tenant \"{$tenant->name}\"", $tenant);

        return redirect($this->superAdminUrl->route('superAdmin.tenants.show', $tenant))->with('status', 'Tenant created.');
    }

    public function show(Tenant $tenant): View
    {
        $plan = $this->salonSubscriptions->effectivePlan($tenant);

        return view('super-admin.tenants.show', [
            'tenant' => $tenant,
            'testSalonIds' => $this->launchOffer->testSalonIds(),
            'activeUserCount' => $this->tenantLimits->activeUserCount($tenant),
            'activeBranchCount' => $this->tenantLimits->activeBranchCount($tenant),
            'plans' => $this->planRepository->getActive(),
            'validUntil' => $this->subscriptionService->validUntil($tenant),
            'daysLeft' => $this->subscriptionService->daysLeft($tenant),
            'events' => $this->subscriptionRepository->eventsFor($tenant->id),
            'payments' => $this->subscriptionRepository->paymentsFor($tenant->id),
            'paymentAmounts' => $plan === null ? [] : collect([1, 3, 6, 12])->mapWithKeys(fn (int $months): array => [$months => $this->pricing->amountForMonths($plan, $months, $tenant)['amount']])->all(),
        ]);
    }

    public function edit(Tenant $tenant): View
    {
        return view('super-admin.tenants.edit', ['tenant' => $tenant, 'plans' => $this->planRepository->getActive()]);
    }

    public function update(UpdateTenantRequest $request, Tenant $tenant): RedirectResponse
    {
        $this->tenantService->update($tenant, $request->validated());

        $this->activityLogger->log('tenant.updated', "Updated tenant \"{$tenant->name}\"", $tenant);

        return redirect($this->superAdminUrl->route('superAdmin.tenants.show', $tenant))->with('status', 'Tenant updated.');
    }

    public function destroy(Tenant $tenant): RedirectResponse
    {
        $this->tenantRepository->update($tenant, ['is_active' => ! $tenant->is_active]);

        $action = $tenant->is_active ? 'tenant.activated' : 'tenant.deactivated';
        $this->activityLogger->log($action, ($tenant->is_active ? 'Activated' : 'Deactivated')." tenant \"{$tenant->name}\"", $tenant);

        return redirect($this->superAdminUrl->route('superAdmin.tenants.index'))->with('status', $tenant->is_active ? 'Tenant activated.' : 'Tenant deactivated.');
    }
}

<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\ChangeTenantPlanRequest;
use App\Http\Requests\SuperAdmin\ExtendTenantValidityRequest;
use App\Http\Requests\SuperAdmin\RecordTenantPaymentRequest;
use App\Http\Requests\SuperAdmin\SetTenantValidUntilRequest;
use App\Http\Requests\SuperAdmin\TenantSubscriptionReasonRequest;
use App\Models\PlatformAdmin;
use App\Models\Tenant;
use App\Services\SuperAdmin\TenantSubscriptionService;
use App\Services\SuperAdminUrl;
use Closure;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;

class TenantSubscriptionController extends Controller
{
    public function __construct(
        private TenantSubscriptionService $subscriptionService,
        private SuperAdminUrl $superAdminUrl,
    ) {}

    public function extend(ExtendTenantValidityRequest $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validated();

        return $this->respond($tenant, 'Validity extended.', fn () => $this->subscriptionService->extendByDays($tenant, (int) $data['days'], $data['reason'], $this->admin()));
    }

    public function setValidUntil(SetTenantValidUntilRequest $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validated();

        return $this->respond($tenant, 'Validity updated.', fn () => $this->subscriptionService->setValidUntil($tenant, Carbon::parse($data['valid_until'])->endOfDay(), $data['reason'], $this->admin()));
    }

    public function changePlan(ChangeTenantPlanRequest $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validated();

        return $this->respond($tenant, 'Plan updated.', fn () => $this->subscriptionService->changePlan($tenant, $data['plan_id'] ?? null, $data['custom_price'] ?? null, $this->admin()));
    }

    public function lock(TenantSubscriptionReasonRequest $request, Tenant $tenant): RedirectResponse
    {
        return $this->respond($tenant, 'Tenant locked.', fn () => $this->subscriptionService->lock($tenant, $request->validated('reason'), $this->admin()));
    }

    public function unlock(TenantSubscriptionReasonRequest $request, Tenant $tenant): RedirectResponse
    {
        return $this->respond($tenant, 'Tenant unlocked.', fn () => $this->subscriptionService->unlock($tenant, $request->validated('reason'), $this->admin()));
    }

    public function recordPayment(RecordTenantPaymentRequest $request, Tenant $tenant): RedirectResponse
    {
        return $this->respond($tenant, 'Payment recorded.', fn () => $this->subscriptionService->recordPayment($tenant, $request->validated(), $this->admin()));
    }

    private function respond(Tenant $tenant, string $message, Closure $action): RedirectResponse
    {
        $redirect = redirect($this->superAdminUrl->route('superAdmin.tenants.show', $tenant));

        try {
            $action();
        } catch (DomainException $exception) {
            return $redirect->withErrors(['subscription' => $exception->getMessage()]);
        }

        return $redirect->with('status', $message);
    }

    private function admin(): ?PlatformAdmin
    {
        return auth('super_admin')->user();
    }
}

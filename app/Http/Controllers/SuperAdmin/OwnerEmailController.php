<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\ChangeOwnerEmailRequest;
use App\Models\Tenant;
use App\Models\User;
use App\Repositories\Contracts\SubscriptionRepositoryInterface;
use App\Services\SuperAdmin\OwnerEmailChangeService;
use App\Services\SuperAdminUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OwnerEmailController extends Controller
{
    public function __construct(
        private OwnerEmailChangeService $ownerEmail,
        private SubscriptionRepositoryInterface $subscriptions,
        private SuperAdminUrl $superAdminUrl,
    ) {}

    public function edit(Tenant $tenant, User $tenantUser): View
    {
        $this->assertOwnerOf($tenant, $tenantUser);

        return view('super-admin.tenant-users.ownerEmail', [
            'tenant' => $tenant,
            'owner' => $tenantUser,
            'paymentReferences' => $this->subscriptions->paymentsFor($tenant->id)->pluck('reference')->filter()->take(3),
            'changes' => $this->ownerEmail->history($tenant, $tenantUser),
        ]);
    }

    public function update(ChangeOwnerEmailRequest $request, Tenant $tenant, User $tenantUser): RedirectResponse
    {
        $this->assertOwnerOf($tenant, $tenantUser);

        $this->ownerEmail->change($tenant, $tenantUser, $request->user('super_admin'), $request->validated());

        return redirect($this->superAdminUrl->route('superAdmin.tenants.users.index', $tenant))->with('status', 'Owner email changed. Both addresses were told.');
    }

    private function assertOwnerOf(Tenant $tenant, User $user): void
    {
        abort_unless($user->tenant_id === $tenant->id, 404);
        abort_unless($user->hasRole('Owner'), 404);
    }
}

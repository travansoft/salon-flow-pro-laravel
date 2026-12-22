<?php

namespace App\Http\Controllers;

use App\Http\Requests\Memberships\AssignMembershipRequest;
use App\Http\Requests\Memberships\UpdateMembershipSettingsRequest;
use App\Repositories\Contracts\ClientRepositoryInterface;
use App\Repositories\Contracts\StaffProfileRepositoryInterface;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Services\MembershipService;
use App\Services\TenantContext;
use App\Services\TenantUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class MembershipsController extends Controller
{
    public function __construct(
        private MembershipService $membershipService,
        private ClientRepositoryInterface $clientRepository,
        private StaffProfileRepositoryInterface $staffProfileRepository,
        private TenantRepositoryInterface $tenantRepository,
        private TenantContext $tenantContext,
        private TenantUrl $tenantUrl,
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('memberships.view'), 403);

        return view('admin.memberships.index', [
            'memberships' => $this->membershipService->memberships(),
            'membershipService' => $this->membershipService,
            'expiryAlertDays' => $this->membershipService->expiryAlertDays(),
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->can('memberships.create'), 403);

        return view('admin.memberships.create', [
            'plans' => $this->membershipService->plans()->where('active', true),
            'clients' => $this->clientRepository->getAll(),
            'staff' => $this->staffProfileRepository->getActive($request->user()->can('billing.assignOwner')),
            'selectedClientId' => $request->integer('client') ?: null,
        ]);
    }

    public function store(AssignMembershipRequest $request): RedirectResponse
    {
        abort_unless($request->user()->can('memberships.create'), 403);

        $data = $request->validated();

        try {
            $this->membershipService->assign(
                $this->clientRepository->findById((int) $data['client_id']),
                $this->membershipService->plans()->firstWhere('id', (int) $data['plan_id']),
                $request->user()->id,
                $data['starts_on'] ?? null,
                isset($data['bill_id']) ? (int) $data['bill_id'] : null,
                $data['payment_method'] ?? null,
                isset($data['staff_profile_id']) ? (int) $data['staff_profile_id'] : null,
            );
        } catch (InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['plan_id' => $exception->getMessage()]);
        }

        return redirect($this->tenantUrl->route('memberships.index'))->with('status', 'Membership assigned.');
    }

    public function updateSettings(UpdateMembershipSettingsRequest $request): RedirectResponse
    {
        abort_unless($request->user()->can('memberships.edit'), 403);

        $this->tenantRepository->update($this->tenantContext->get(), $request->validated());

        return back()->with('status', 'Expiry alert updated.');
    }
}

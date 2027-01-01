<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\ExtendTrialRequest;
use App\Models\Tenant;
use App\Services\SuperAdmin\TrialExtensionService;
use App\Services\SuperAdminUrl;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrialExtensionsController extends Controller
{
    public function __construct(
        private TrialExtensionService $trials,
        private SuperAdminUrl $superAdminUrl,
    ) {}

    public function index(Request $request): View
    {
        $search = $request->string('search')->value() ?: null;

        return view('super-admin.trials.index', [
            'tenants' => $this->trials->trialSalons($search),
            'search' => $search,
        ]);
    }

    public function show(Tenant $tenant): View
    {
        return view('super-admin.trials.show', [
            'tenant' => $tenant,
            'extendable' => $this->trials->isExtendable($tenant),
            'extensions' => $this->trials->extensions($tenant),
        ]);
    }

    public function create(Tenant $tenant): View
    {
        abort_unless($this->trials->isExtendable($tenant), 404);

        return view('super-admin.trials.extend', ['tenant' => $tenant]);
    }

    public function store(ExtendTrialRequest $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validated();
        $redirect = redirect($this->superAdminUrl->route('superAdmin.trials.show', $tenant));

        try {
            $this->trials->extend($tenant, (int) $data['days'], $data['reason'], $request->user('super_admin'));
        } catch (DomainException $exception) {
            return $redirect->withErrors(['subscription' => $exception->getMessage()]);
        }

        return $redirect->with('status', 'Trial extended.');
    }
}

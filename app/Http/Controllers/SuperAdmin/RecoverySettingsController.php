<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\UpdateRecoverySettingsRequest;
use App\Services\RecoverySettingsService;
use App\Services\SuperAdmin\SuperAdminActivityLogger;
use App\Services\SuperAdminUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RecoverySettingsController extends Controller
{
    public function __construct(
        private RecoverySettingsService $settings,
        private SuperAdminActivityLogger $activityLogger,
        private SuperAdminUrl $superAdminUrl,
    ) {}

    public function show(): View
    {
        return view('super-admin.account-recovery.show', ['settings' => $this->settings->values()]);
    }

    public function edit(): View
    {
        return view('super-admin.account-recovery.edit', ['settings' => $this->settings->values()]);
    }

    public function update(UpdateRecoverySettingsRequest $request): RedirectResponse
    {
        $this->settings->save($request->validated());
        $this->activityLogger->log('account_recovery.settings_updated', 'Updated the account recovery settings');

        return redirect($this->superAdminUrl->route('superAdmin.accountRecovery.show'))->with('status', 'Account recovery settings saved.');
    }
}

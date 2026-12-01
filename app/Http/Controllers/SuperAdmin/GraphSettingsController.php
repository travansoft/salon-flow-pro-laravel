<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\UpdateGraphSettingsRequest;
use App\Services\SuperAdmin\EmailSettingsService;
use App\Services\SuperAdminUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class GraphSettingsController extends Controller
{
    public function __construct(
        private EmailSettingsService $emailSettings,
        private SuperAdminUrl $superAdminUrl,
    ) {}

    public function edit(): View
    {
        return view('super-admin.email-settings.graph', ['settings' => $this->emailSettings->overview()]);
    }

    public function update(UpdateGraphSettingsRequest $request): RedirectResponse
    {
        $this->emailSettings->save($request->settingValues());

        return redirect($this->superAdminUrl->route('superAdmin.emailSettings.index'))->with('status', 'Microsoft 365 settings saved.');
    }
}

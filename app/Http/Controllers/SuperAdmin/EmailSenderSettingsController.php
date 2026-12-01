<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\UpdateEmailSenderSettingsRequest;
use App\Services\SuperAdmin\EmailSettingsService;
use App\Services\SuperAdminUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EmailSenderSettingsController extends Controller
{
    public function __construct(
        private EmailSettingsService $emailSettings,
        private SuperAdminUrl $superAdminUrl,
    ) {}

    public function edit(): View
    {
        return view('super-admin.email-settings.sender', ['settings' => $this->emailSettings->overview()]);
    }

    public function update(UpdateEmailSenderSettingsRequest $request): RedirectResponse
    {
        $this->emailSettings->save($request->settingValues());

        return redirect($this->superAdminUrl->route('superAdmin.emailSettings.index'))->with('status', 'Active mailer and sender saved.');
    }
}

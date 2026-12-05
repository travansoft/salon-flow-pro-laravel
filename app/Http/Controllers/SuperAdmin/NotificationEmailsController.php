<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\UpdateNotificationEmailsRequest;
use App\Services\SuperAdmin\EmailSettingsService;
use App\Services\SuperAdminUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class NotificationEmailsController extends Controller
{
    public function __construct(
        private EmailSettingsService $emailSettings,
        private SuperAdminUrl $superAdminUrl,
    ) {}

    public function edit(): View
    {
        return view('super-admin.email-settings.notifications', ['emails' => $this->emailSettings->notificationEmails()]);
    }

    public function update(UpdateNotificationEmailsRequest $request): RedirectResponse
    {
        $this->emailSettings->saveNotificationEmails($request->emailList());

        return redirect($this->superAdminUrl->route('superAdmin.emailSettings.index'))->with('status', 'Admin notification emails saved.');
    }
}

<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\SendTestEmailRequest;
use App\Services\SuperAdmin\EmailSettingsService;
use App\Services\SuperAdminUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EmailSettingsController extends Controller
{
    public function __construct(
        private EmailSettingsService $emailSettings,
        private SuperAdminUrl $superAdminUrl,
    ) {}

    public function index(): View
    {
        return view('super-admin.email-settings.index', ['settings' => $this->emailSettings->overview()]);
    }

    public function test(SendTestEmailRequest $request): RedirectResponse
    {
        $result = $this->emailSettings->sendTest($request->validated('test_recipient'));

        return redirect($this->superAdminUrl->route('superAdmin.emailSettings.index'))
            ->with($result['ok'] ? 'status' : 'email_test_error', $result['message']);
    }
}

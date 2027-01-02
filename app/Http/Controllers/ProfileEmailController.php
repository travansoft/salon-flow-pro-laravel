<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\UpdateEmailRequest;
use App\Services\EmailConfirmationService;
use App\Services\TenantContext;
use App\Services\TenantUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileEmailController extends Controller
{
    public function __construct(
        private EmailConfirmationService $confirmation,
        private TenantContext $tenantContext,
        private TenantUrl $tenantUrl,
    ) {}

    public function edit(Request $request): View
    {
        return view('admin.profile.edit-email', ['user' => $request->user()]);
    }

    public function update(UpdateEmailRequest $request): RedirectResponse
    {
        $this->confirmation->changeEmail($request->user(), $this->tenantContext->get(), $request->validated('email'));

        return $this->toProfile('Check your inbox and confirm your email.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $this->confirmation->send($request->user(), $this->tenantContext->get());

        return $this->toProfile('We sent the confirmation mail again.');
    }

    private function toProfile(string $status): RedirectResponse
    {
        return redirect($this->tenantUrl->route('profile.show'))->with('status', $status);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\Registration\RegisterSalonRequest;
use App\Http\Requests\Registration\ResendVerificationRequest;
use App\Services\SalonRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function __construct(private SalonRegistrationService $registration) {}

    public function create(): View
    {
        return view('public.register', ['trialDays' => $this->registration->trialDays()]);
    }

    public function store(RegisterSalonRequest $request): RedirectResponse
    {
        $email = $request->input('email');

        if (! $request->isBot()) {
            $this->registration->register($request->salonData());
        }

        return redirect()->route('registration.sent')->with('registered_email', $email);
    }

    public function sent(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('registered_email');

        if (! $email) {
            return redirect()->route('registration.create');
        }

        $request->session()->keep('registered_email');

        return view('public.register-sent', ['email' => $email]);
    }

    public function verify(Request $request, string $tenantId): View
    {
        $tenant = $this->registration->findTenant((int) $tenantId);

        if (! $request->hasValidSignature() || $tenant === null) {
            return view('public.verify-invalid');
        }

        $tenant = $this->registration->verify($tenant);

        return view('public.verify-success', [
            'tenant' => $tenant,
            'urls' => $this->registration->loginUrls($tenant),
        ]);
    }

    public function resend(ResendVerificationRequest $request): RedirectResponse
    {
        $email = mb_strtolower(trim($request->validated('email')));

        $this->registration->resend($email);

        return redirect()->route('registration.sent')
            ->with('registered_email', $email)
            ->with('status', 'If a pending registration exists for this email, a new confirmation link is on its way.');
    }
}

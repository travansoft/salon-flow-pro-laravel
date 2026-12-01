<?php

namespace App\Http\Controllers;

use App\Http\Requests\Registration\RegisterSalonRequest;
use App\Http\Requests\Registration\ResendVerificationRequest;
use App\Services\PlanCatalogService;
use App\Services\SalonRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function __construct(private SalonRegistrationService $registration) {}

    public function create(Request $request, PlanCatalogService $catalog): View
    {
        return view('public.register', $catalog->signupContext($request->string('plan')->value() ?: null, $request->string('mode')->value() ?: null, $request->string('billing')->value() ?: null));
    }

    public function store(RegisterSalonRequest $request): RedirectResponse
    {
        $email = $request->input('email');

        $data = $request->salonData();

        $salonId = $request->isBot()
            ? $this->registration->previewSalonId($data)
            : $this->registration->register($data)->slug;

        return redirect()->route('registration.sent')
            ->with('registered_email', $email)
            ->with('registered_salon_id', $salonId);
    }

    public function sent(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('registered_email');

        if (! $email) {
            return redirect()->route('registration.create');
        }

        $request->session()->keep(['registered_email', 'registered_salon_id']);

        return view('public.register-sent', ['email' => $email, 'salonId' => $request->session()->get('registered_salon_id')]);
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
            'loginUrl' => $this->registration->loginUrl($tenant),
            'due' => $tenant->signup_mode === 'pay_now' ? $this->registration->paymentDue($tenant) : null,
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

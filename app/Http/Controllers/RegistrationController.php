<?php

namespace App\Http\Controllers;

use App\Enums\SubscriptionStatus;
use App\Http\Middleware\CaptureSignupSource;
use App\Http\Requests\Registration\RegisterSalonRequest;
use App\Http\Requests\Registration\ResendVerificationRequest;
use App\Services\PlanCatalogService;
use App\Services\SalonRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    private const VerifiedKey = 'verified_tenant_id';

    public function __construct(private SalonRegistrationService $registration) {}

    public function create(Request $request, PlanCatalogService $catalog): View
    {
        return view('public.register', $catalog->signupContext($request->string('plan')->value() ?: null, $request->string('mode')->value() ?: null, $request->string('billing')->value() ?: null));
    }

    public function store(RegisterSalonRequest $request): RedirectResponse
    {
        $email = $request->input('email');

        $data = $request->salonData();

        if ($request->isBot()) {
            return $this->toSentPage($email, $this->registration->previewSalonId($data));
        }

        $data['source'] = $request->session()->get(CaptureSignupSource::SessionKey, []);
        $tenant = $this->registration->register($data);

        return $this->toSentPage($email, $tenant->slug)->with('analytics_events', [[
            'name' => 'sign_up',
            'params' => ['plan' => $tenant->plan?->slug, 'mode' => $tenant->signup_mode, 'billing' => $tenant->billing_period],
        ]]);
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

    public function verify(Request $request, string $tenantId): View|RedirectResponse
    {
        $tenant = $this->registration->findTenant((int) $tenantId);

        if (! $request->hasValidSignature() || $tenant === null) {
            return view('public.verify-invalid');
        }

        $firstVisit = $tenant->subscription_status === SubscriptionStatus::PendingVerification;
        $tenant = $this->registration->verify($tenant);

        $request->session()->put(self::VerifiedKey, $tenant->id);

        if ($firstVisit && $tenant->signup_mode !== 'pay_now') {
            $request->session()->flash('analytics_events', [['name' => 'trial_verified', 'params' => ['plan' => $tenant->plan?->slug]]]);
        }

        // A clean address, so the signed link never reaches analytics.
        return redirect()->route('registration.verified');
    }

    public function verified(Request $request): View|RedirectResponse
    {
        $tenant = $this->registration->findTenant((int) $request->session()->get(self::VerifiedKey));

        if ($tenant === null) {
            return redirect()->route('registration.create');
        }

        return view('public.verify-success', [
            'tenant' => $tenant,
            'loginUrl' => $this->registration->loginUrl($tenant),
            'trialDaysLeft' => $this->registration->trialDaysLeft($tenant),
            'due' => $tenant->signup_mode === 'pay_now' ? $this->registration->paymentDue($tenant) : null,
        ]);
    }

    private function toSentPage(string $email, string $salonId): RedirectResponse
    {
        return redirect()->route('registration.sent')
            ->with('registered_email', $email)
            ->with('registered_salon_id', $salonId);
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

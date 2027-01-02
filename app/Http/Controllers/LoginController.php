<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Services\RememberedSalonService;
use App\Services\SalonLoginService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(
        private SalonLoginService $salonLogin,
        private TenantContext $tenantContext,
        private RememberedSalonService $rememberedSalon,
    ) {}

    public function create(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect($this->pathFor($request, 'dashboard'));
        }

        return view('auth.login', ['salon' => $this->tenantContext->get()]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $error = $this->salonLogin->attempt($this->tenantContext->get()->slug, $request->validated(), $request->ip());

        if ($error !== null) {
            return back()->withErrors(['username' => $error])->onlyInput('username');
        }

        $request->session()->regenerate();
        $this->rememberedSalon->remember($this->tenantContext->get()->slug);

        return redirect($this->destination($request));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $loginPath = $this->pathFor($request, 'login');

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect($loginPath);
    }

    /** Follows the page the visitor was sent away from, but only inside this salon. */
    private function destination(Request $request): string
    {
        $intended = (string) $request->session()->pull('url.intended');

        return str_starts_with($intended, $this->pathFor($request, ''))
            ? $intended
            : $this->pathFor($request, 'dashboard');
    }

    /**
     * Builds a same-style URL for the given tail path: keeps the {slug}
     * prefix when the request was reached via salonflow.test/{slug}/..., or
     * uses the bare subdomain host otherwise.
     */
    private function pathFor(Request $request, string $tail): string
    {
        $slugPrefix = $request->attributes->get('tenant_slug_prefix');

        if ($slugPrefix) {
            return $request->getSchemeAndHttpHost()."/{$slugPrefix}/{$tail}";
        }

        return $request->getSchemeAndHttpHost()."/{$tail}";
    }
}

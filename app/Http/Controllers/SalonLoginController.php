<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\SalonLoginRequest;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Services\SalonLoginService;
use App\Services\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SalonLoginController extends Controller
{
    public function __construct(
        private TenantRepositoryInterface $tenants,
        private TenantContext $tenantContext,
        private SalonLoginService $salonLogin,
    ) {}

    public function create(): View
    {
        return view('auth.login', ['salonId' => null]);
    }

    public function store(SalonLoginRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $tenant = $this->tenants->findActiveBySlug($data['salon_id']);

        if ($tenant !== null) {
            $this->tenantContext->set($tenant);
        }

        $error = $this->salonLogin->attempt(
            $data['salon_id'],
            ['username' => $data['username'], 'password' => $data['password']],
            $request->ip(),
            $tenant !== null,
        );

        if ($error !== null) {
            return back()->withErrors(['username' => $error])->onlyInput('salon_id', 'username');
        }

        $request->session()->regenerate();

        return redirect($this->destination($request, $tenant->slug));
    }

    /** Follows the page the visitor was sent away from, but only inside this salon. */
    private function destination(Request $request, string $slug): string
    {
        $home = $request->getSchemeAndHttpHost()."/{$slug}/";
        $intended = (string) $request->session()->pull('url.intended');

        return str_starts_with($intended, $home) ? $intended : "{$home}dashboard";
    }
}

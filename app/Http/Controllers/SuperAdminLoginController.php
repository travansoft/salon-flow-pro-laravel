<?php

namespace App\Http\Controllers;

use App\Http\Requests\SuperAdmin\SuperAdminLoginRequest;
use App\Services\SuperAdminUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SuperAdminLoginController extends Controller
{
    public function __construct(private SuperAdminUrl $superAdminUrl) {}

    public function create(Request $request): View|RedirectResponse
    {
        if (Auth::guard('super_admin')->check()) {
            return redirect($this->dashboardUrl());
        }

        return view('super-admin.login');
    }

    public function store(SuperAdminLoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();

        if (! Auth::guard('super_admin')->attempt($credentials)) {
            return back()->withErrors(['username' => 'Invalid credentials.'])->onlyInput('username');
        }

        $request->session()->regenerate();

        return redirect()->intended($this->dashboardUrl());
    }

    public function destroy(Request $request): RedirectResponse
    {
        $loginPath = $this->superAdminUrl->route('superAdmin.login');

        Auth::guard('super_admin')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect($loginPath);
    }

    private function dashboardUrl(): string
    {
        return rtrim($this->superAdminUrl->route('superAdmin.dashboard'), '/');
    }
}

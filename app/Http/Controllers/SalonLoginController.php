<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\SalonLoginRequest;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Services\RememberedSalonService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SalonLoginController extends Controller
{
    public function __construct(
        private TenantRepositoryInterface $tenants,
        private RememberedSalonService $rememberedSalon,
    ) {}

    public function create(Request $request): View|RedirectResponse
    {
        if ($request->boolean('change')) {
            $this->rememberedSalon->forget();

            return view('auth.login', ['salon' => null]);
        }

        $salon = $this->rememberedSalon->current($request);

        if ($salon === null) {
            return view('auth.login', ['salon' => null]);
        }

        return redirect()->route('login.bySlug', ['slug' => $salon->slug]);
    }

    public function store(SalonLoginRequest $request): RedirectResponse
    {
        $salon = $this->tenants->findActiveBySlug($request->validated('salon_id'));

        if ($salon === null) {
            return back()->withErrors(['salon_id' => 'We could not find that Salon ID.'])->onlyInput('salon_id');
        }

        return redirect()->route('login.bySlug', ['slug' => $salon->slug]);
    }
}

<?php

namespace App\Services;

use App\Models\Tenant;
use App\Repositories\Contracts\TenantRepositoryInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class RememberedSalonService
{
    public const CookieName = 'salon_id';

    private const Minutes = 525600;

    public function __construct(private TenantRepositoryInterface $tenants) {}

    public function remember(string $salonId): void
    {
        Cookie::queue(self::CookieName, $salonId, self::Minutes);
    }

    public function forget(): void
    {
        Cookie::queue(Cookie::forget(self::CookieName));
    }

    /** The salon this browser last signed in to, if it can still be signed in to. */
    public function current(Request $request): ?Tenant
    {
        $salonId = $request->cookie(self::CookieName);

        if (! is_string($salonId)) {
            return null;
        }

        $tenant = $this->tenants->findActiveBySlug($salonId);

        if ($tenant === null) {
            $this->forget();
        }

        return $tenant;
    }
}

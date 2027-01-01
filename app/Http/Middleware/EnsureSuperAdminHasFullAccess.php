<?php

namespace App\Http\Middleware;

use App\Services\SuperAdminUrl;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdminHasFullAccess
{
    public function __construct(private SuperAdminUrl $superAdminUrl) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user('super_admin')?->isOperations()) {
            return $next($request);
        }

        if ($request->routeIs('superAdmin.dashboard*')) {
            return redirect($this->superAdminUrl->route('superAdmin.marketing.show'));
        }

        abort(403);
    }
}

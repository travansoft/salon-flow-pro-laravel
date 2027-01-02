<?php

namespace App\Http\Middleware;

use App\Services\SalonSubscriptionService;
use App\Services\SubscriptionService;
use App\Services\TenantContext;
use App\Services\TenantUrl;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantSubscriptionActive
{
    private const ReadMethods = ['GET', 'HEAD', 'OPTIONS'];

    /** @var array<int, string> */
    private const AllowedWhenLocked = [
        'login.store',
        'logout',
        'password.update',
        'profileEmail.update',
        'profileEmail.resend',
        'impersonation.stop',
        'branchSwitcher.update',
        'subscription.checkout',
        'subscription.callback',
        'subscription.transactions.refresh',
        'api.auth.login',
        'api.auth.logout',
    ];

    public const LockedMessage = 'This salon\'s subscription has expired. Renew it to make changes; your data is still available to view.';

    public function __construct(
        private TenantContext $tenantContext,
        private SubscriptionService $subscriptions,
        private SalonSubscriptionService $salonSubscriptions,
        private TenantUrl $tenantUrl,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $this->tenantContext->get();

        if ($tenant === null) {
            return $next($request);
        }

        if (in_array($request->method(), self::ReadMethods, true)) {
            return $next($request);
        }

        if (! $this->subscriptions->isLocked($tenant)) {
            return $next($request);
        }

        if ($this->isAllowedWhenLocked($request)) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->is('api/*', '*/api/v1/*')) {
            return response()->json([
                'message' => self::LockedMessage,
                'code' => 'subscription_locked',
                'renew_url' => $this->salonSubscriptions->renewUrl($tenant),
            ], 402);
        }

        return redirect($this->tenantUrl->route('subscription.show'))->with('error', self::LockedMessage);
    }

    private function isAllowedWhenLocked(Request $request): bool
    {
        $name = $request->route()?->getName();

        if ($name === null) {
            return false;
        }

        return in_array(preg_replace('/\.bySlug$/', '', $name), self::AllowedWhenLocked, true);
    }
}

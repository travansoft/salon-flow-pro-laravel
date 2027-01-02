<?php

use App\Http\Middleware\CaptureSignupSource;
use App\Http\Middleware\CountCampaignVisit;
use App\Http\Middleware\EnsureApiUserBelongsToTenant;
use App\Http\Middleware\EnsureBranchRequest;
use App\Http\Middleware\EnsureSuperAdminHasFullAccess;
use App\Http\Middleware\EnsureSuperAdminRequest;
use App\Http\Middleware\EnsureTenantRequest;
use App\Http\Middleware\EnsureTenantSubscriptionActive;
use App\Http\Middleware\EnsureUserBelongsToTenant;
use App\Http\Middleware\KeepSandboxOutOfSearch;
use App\Http\Middleware\ResolveApiBranch;
use App\Http\Middleware\ResolveBranch;
use App\Http\Middleware\ResolveTenant;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: '',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->validateCsrfTokens(except: [
            'payments/*/webhook',
            'subscription/payment/*/callback',
            '*/subscription/payment/*/callback',
        ]);

        $middleware->web(prepend: [
            ResolveTenant::class,
        ]);

        $middleware->api(prepend: [
            ResolveTenant::class,
        ]);

        $middleware->append(KeepSandboxOutOfSearch::class);

        $middleware->web(append: [
            EnsureUserBelongsToTenant::class,
            ResolveBranch::class,
        ]);

        // Branch-scoped models resolve implicit route-model-bindings (e.g.
        // {category}, {product}) through SubstituteBindings, so BranchContext
        // must already be set by then — custom middleware isn't in Laravel's
        // default priority list otherwise, so it would run after bindings.
        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: EnsureUserBelongsToTenant::class,
        );
        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: ResolveBranch::class,
        );

        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: EnsureApiUserBelongsToTenant::class,
        );
        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: ResolveApiBranch::class,
        );

        $middleware->alias([
            'signup.source' => CaptureSignupSource::class,
            'campaign.count' => CountCampaignVisit::class,
            'super_admin.only' => EnsureSuperAdminRequest::class,
            'super_admin.full' => EnsureSuperAdminHasFullAccess::class,
            'tenant.only' => EnsureTenantRequest::class,
            'subscription.active' => EnsureTenantSubscriptionActive::class,
            'branch.only' => EnsureBranchRequest::class,
            'api.tenant' => EnsureApiUserBelongsToTenant::class,
            'api.branch' => ResolveApiBranch::class,
            'permission' => PermissionMiddleware::class,
            'role' => RoleMiddleware::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->attributes->get('is_super_admin_request')) {
                $path = $request->getHost() === config('tenancy.main_domain') ? '/admin/login' : '/login';

                return $request->getSchemeAndHttpHost().$path;
            }

            if ($request->getHost() !== config('tenancy.main_domain')) {
                return $request->getSchemeAndHttpHost().'/login';
            }

            $slugPrefix = $request->attributes->get('tenant_slug_prefix');

            if ($slugPrefix) {
                return $request->getSchemeAndHttpHost()."/{$slugPrefix}/login";
            }

            return $request->getSchemeAndHttpHost().'/';
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Secrets typed into the marketing settings must not be flashed back to the session.
        $exceptions->dontFlash(['token']);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*', '*/api/v1/*') || $request->expectsJson(),
        );
    })->create();

<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\OrganizationController;
use App\Http\Controllers\Api\V1\RegistrationController;
use Illuminate\Support\Facades\Route;

$mainDomain = config('tenancy.main_domain');

/**
 * Registers the mobile JSON API. Mirrors routes/web.php's dual addressing:
 * https://{subdomain}.{main}/api/v1/... and https://{main}/{slug}/api/v1/...
 * Each routes/api/*.php module file returns a closure taking the name suffix
 * and is registered inside the authenticated group below.
 */
$registerApiRoutes = function (string $nameSuffix = ''): void {
    Route::prefix('api/v1')->group(function () use ($nameSuffix): void {
        Route::get('/organization', [OrganizationController::class, 'show'])
            ->middleware('throttle:30,1')
            ->name("api.organization.show{$nameSuffix}");

        Route::post('/auth/login', [AuthController::class, 'login'])
            ->middleware('throttle:10,1')
            ->name("api.auth.login{$nameSuffix}");

        Route::middleware(['auth:sanctum', 'api.tenant', 'api.branch'])->group(function () use ($nameSuffix): void {
            Route::get('/auth/me', [AuthController::class, 'me'])->name("api.auth.me{$nameSuffix}");
            Route::post('/auth/logout', [AuthController::class, 'logout'])->name("api.auth.logout{$nameSuffix}");

            foreach (glob(base_path('routes/api/*.php')) as $moduleFile) {
                (require $moduleFile)($nameSuffix);
            }
        });
    });
};

Route::domain($mainDomain)->prefix('api/v1')->group(function (): void {
    Route::post('/register', [RegistrationController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('api.register');

    Route::get('/plans', [RegistrationController::class, 'plans'])
        ->middleware('throttle:60,1')
        ->name('api.plans');
});

Route::domain('{subdomain}.'.$mainDomain)->middleware(['tenant.only', 'subscription.active'])->group(function () use ($registerApiRoutes): void {
    $registerApiRoutes();
});

Route::domain($mainDomain)->middleware(['tenant.only', 'subscription.active'])->prefix('/{slug}')
    ->where(['slug' => '(?!admin$|login$|register$|api$)[a-z0-9-]+'])
    ->group(function () use ($registerApiRoutes): void {
        $registerApiRoutes('.bySlug');
    });

<?php

use App\Http\Controllers\Api\V1\DashboardController;
use Illuminate\Support\Facades\Route;

return function (string $nameSuffix): void {
    Route::middleware('permission:dashboard.view')->group(function () use ($nameSuffix): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name("api.dashboard.index{$nameSuffix}");
    });
};

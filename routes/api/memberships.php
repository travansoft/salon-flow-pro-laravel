<?php

use App\Http\Controllers\Api\V1\MembershipPlansController;
use App\Http\Controllers\Api\V1\MembershipsController;
use Illuminate\Support\Facades\Route;

return function (string $nameSuffix): void {
    Route::middleware('permission:memberships.view')->group(function () use ($nameSuffix): void {
        Route::get('/memberships/plans', [MembershipPlansController::class, 'index'])->name("api.memberships.plans.index{$nameSuffix}");
        Route::get('/memberships/expiring', [MembershipsController::class, 'expiring'])->name("api.memberships.expiring{$nameSuffix}");
        Route::get('/memberships', [MembershipsController::class, 'index'])->name("api.memberships.index{$nameSuffix}");
    });

    Route::middleware('permission:memberships.create')->group(function () use ($nameSuffix): void {
        Route::post('/memberships/plans', [MembershipPlansController::class, 'store'])->name("api.memberships.plans.store{$nameSuffix}");
        Route::post('/memberships', [MembershipsController::class, 'store'])->name("api.memberships.store{$nameSuffix}");
    });

    Route::middleware('permission:memberships.edit')->group(function () use ($nameSuffix): void {
        Route::put('/memberships/plans/{planId}', [MembershipPlansController::class, 'update'])->whereNumber('planId')->name("api.memberships.plans.update{$nameSuffix}");
    });

    Route::middleware('permission:memberships.delete')->group(function () use ($nameSuffix): void {
        Route::delete('/memberships/plans/{planId}', [MembershipPlansController::class, 'destroy'])->whereNumber('planId')->name("api.memberships.plans.destroy{$nameSuffix}");
    });
};

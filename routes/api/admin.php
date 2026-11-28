<?php

use App\Http\Controllers\Api\V1\BranchesController;
use App\Http\Controllers\Api\V1\BridalEngagementBillsController;
use App\Http\Controllers\Api\V1\BridalEngagementsController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\RolesController;
use App\Http\Controllers\Api\V1\SettingsController;
use App\Http\Controllers\Api\V1\UsersController;
use Illuminate\Support\Facades\Route;

return function (string $nameSuffix): void {
    Route::get('/profile', [ProfileController::class, 'show'])->name("api.profile.show{$nameSuffix}");
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name("api.profile.password{$nameSuffix}");

    Route::middleware('permission:settings.view')->get('/settings', [SettingsController::class, 'show'])->name("api.settings.show{$nameSuffix}");
    Route::middleware('permission:settings.edit')->put('/settings', [SettingsController::class, 'update'])->name("api.settings.update{$nameSuffix}");

    Route::middleware('permission:users.view')->group(function () use ($nameSuffix): void {
        Route::get('/users', [UsersController::class, 'index'])->name("api.users.index{$nameSuffix}");
        Route::get('/users/options', [UsersController::class, 'options'])->name("api.users.options{$nameSuffix}");
        Route::get('/users/{managedUser}', [UsersController::class, 'show'])->name("api.users.show{$nameSuffix}");
    });
    Route::middleware('permission:users.create')->post('/users', [UsersController::class, 'store'])->name("api.users.store{$nameSuffix}");
    Route::middleware('permission:users.edit')->group(function () use ($nameSuffix): void {
        Route::put('/users/{managedUser}', [UsersController::class, 'update'])->name("api.users.update{$nameSuffix}");
        Route::put('/users/{managedUser}/toggle-login', [UsersController::class, 'toggleLogin'])->name("api.users.toggleLogin{$nameSuffix}");
    });

    Route::middleware('permission:roles.view')->group(function () use ($nameSuffix): void {
        Route::get('/roles', [RolesController::class, 'index'])->name("api.roles.index{$nameSuffix}");
        Route::get('/roles/matrix', [RolesController::class, 'matrix'])->name("api.roles.matrix{$nameSuffix}");
        Route::get('/roles/{role}', [RolesController::class, 'show'])->name("api.roles.show{$nameSuffix}");
    });
    Route::middleware('permission:roles.create')->post('/roles', [RolesController::class, 'store'])->name("api.roles.store{$nameSuffix}");
    Route::middleware('permission:roles.edit')->put('/roles/{role}', [RolesController::class, 'update'])->name("api.roles.update{$nameSuffix}");
    Route::middleware('permission:roles.delete')->delete('/roles/{role}', [RolesController::class, 'destroy'])->name("api.roles.destroy{$nameSuffix}");

    Route::middleware('permission:branches.view')->group(function () use ($nameSuffix): void {
        Route::get('/branches', [BranchesController::class, 'index'])->name("api.branches.index{$nameSuffix}");
        Route::get('/branches/{branch}', [BranchesController::class, 'show'])->name("api.branches.show{$nameSuffix}");
    });
    Route::middleware('permission:branches.create')->post('/branches', [BranchesController::class, 'store'])->name("api.branches.store{$nameSuffix}");
    Route::middleware('permission:branches.edit')->put('/branches/{branch}', [BranchesController::class, 'update'])->name("api.branches.update{$nameSuffix}");
    Route::middleware('permission:branches.delete')->delete('/branches/{branch}', [BranchesController::class, 'destroy'])->name("api.branches.destroy{$nameSuffix}");

    Route::middleware('permission:appointments.view')->group(function () use ($nameSuffix): void {
        Route::get('/bridal-engagements', [BridalEngagementsController::class, 'index'])->name("api.bridalEngagements.index{$nameSuffix}");
        Route::get('/bridal-engagements/{bridalEngagement}', [BridalEngagementsController::class, 'show'])->name("api.bridalEngagements.show{$nameSuffix}");
    });
    Route::middleware('permission:appointments.create')->post('/bridal-engagements', [BridalEngagementsController::class, 'store'])->name("api.bridalEngagements.store{$nameSuffix}");
    Route::middleware('permission:appointments.edit')->put('/bridal-engagements/{bridalEngagement}', [BridalEngagementsController::class, 'update'])->name("api.bridalEngagements.update{$nameSuffix}");
    Route::middleware('permission:appointments.delete')->delete('/bridal-engagements/{bridalEngagement}', [BridalEngagementsController::class, 'destroy'])->name("api.bridalEngagements.destroy{$nameSuffix}");

    Route::middleware('permission:billing.create')->group(function () use ($nameSuffix): void {
        Route::get('/bridal-engagements/{bridalEngagement}/bills/lookup', [BridalEngagementBillsController::class, 'lookup'])->name("api.bridalEngagements.bills.lookup{$nameSuffix}");
        Route::post('/bridal-engagements/{bridalEngagement}/bills', [BridalEngagementBillsController::class, 'store'])->name("api.bridalEngagements.bills.store{$nameSuffix}");
        Route::post('/bridal-engagements/{bridalEngagement}/bills/attach', [BridalEngagementBillsController::class, 'attach'])->name("api.bridalEngagements.bills.attach{$nameSuffix}");
        Route::delete('/bridal-engagements/{bridalEngagement}/bills/{bill}', [BridalEngagementBillsController::class, 'detach'])->name("api.bridalEngagements.bills.detach{$nameSuffix}");
    });
};

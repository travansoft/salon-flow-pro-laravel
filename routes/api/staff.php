<?php

use App\Http\Controllers\Api\V1\DesignationsController;
use App\Http\Controllers\Api\V1\StaffController;
use App\Http\Controllers\Api\V1\StaffLeaveRequestsController;
use App\Http\Controllers\Api\V1\StaffLoginController;
use Illuminate\Support\Facades\Route;

return function (string $nameSuffix): void {
    Route::middleware('permission:staff.view')->group(function () use ($nameSuffix): void {
        Route::get('/staff', [StaffController::class, 'index'])->name("api.staff.index{$nameSuffix}");
        Route::get('/staff/leave-requests', [StaffLeaveRequestsController::class, 'index'])->name("api.staff.leaveRequests.index{$nameSuffix}");
        Route::get('/designations', [DesignationsController::class, 'index'])->name("api.designations.index{$nameSuffix}");
        Route::get('/staff/{staff}', [StaffController::class, 'show'])->whereNumber('staff')->name("api.staff.show{$nameSuffix}");
    });

    Route::middleware('permission:staff.create|staff.edit')->group(function () use ($nameSuffix): void {
        Route::get('/staff/options', [StaffController::class, 'options'])->name("api.staff.options{$nameSuffix}");
    });

    Route::middleware('permission:staff.create')->group(function () use ($nameSuffix): void {
        Route::post('/staff', [StaffController::class, 'store'])->name("api.staff.store{$nameSuffix}");
        Route::post('/designations', [DesignationsController::class, 'store'])->name("api.designations.store{$nameSuffix}");
    });

    Route::middleware('permission:staff.edit')->group(function () use ($nameSuffix): void {
        Route::put('/staff/{staff}', [StaffController::class, 'update'])->whereNumber('staff')->name("api.staff.update{$nameSuffix}");
        Route::post('/staff/leave-requests', [StaffLeaveRequestsController::class, 'store'])->name("api.staff.leaveRequests.store{$nameSuffix}");
        Route::put('/staff/leave-requests/{leaveRequest}', [StaffLeaveRequestsController::class, 'update'])->whereNumber('leaveRequest')->name("api.staff.leaveRequests.update{$nameSuffix}");
        Route::put('/designations/{designation}', [DesignationsController::class, 'update'])->whereNumber('designation')->name("api.designations.update{$nameSuffix}");
        Route::put('/staff/{staff}/login/disable', [StaffLoginController::class, 'disable'])->whereNumber('staff')->name("api.staff.login.disable{$nameSuffix}");
        Route::put('/staff/{staff}/login/enable', [StaffLoginController::class, 'enable'])->whereNumber('staff')->name("api.staff.login.enable{$nameSuffix}");
    });

    Route::middleware('permission:staff.delete')->group(function () use ($nameSuffix): void {
        Route::delete('/staff/{staff}', [StaffController::class, 'destroy'])->whereNumber('staff')->name("api.staff.destroy{$nameSuffix}");
        Route::delete('/designations/{designation}', [DesignationsController::class, 'destroy'])->whereNumber('designation')->name("api.designations.destroy{$nameSuffix}");
    });
};

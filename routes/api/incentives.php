<?php

use App\Http\Controllers\Api\V1\IncentiveProgressController;
use App\Http\Controllers\Api\V1\IncentiveSettingsController;
use App\Http\Controllers\Api\V1\IncentiveTargetsController;
use App\Http\Controllers\Api\V1\StaffBonusesController;
use Illuminate\Support\Facades\Route;

return function (string $nameSuffix): void {
    Route::middleware('permission:incentives.view')->group(function () use ($nameSuffix): void {
        Route::get('/incentives/progress', [IncentiveProgressController::class, 'index'])->name("api.incentives.progress.index{$nameSuffix}");
        Route::get('/incentives/progress/{staffProfile}', [IncentiveProgressController::class, 'show'])->whereNumber('staffProfile')->name("api.incentives.progress.show{$nameSuffix}");
        Route::get('/incentives/bonuses', [StaffBonusesController::class, 'index'])->name("api.incentives.bonuses.index{$nameSuffix}");
    });

    Route::middleware('permission:incentives.create')->group(function () use ($nameSuffix): void {
        Route::post('/incentives/slabs', [IncentiveSettingsController::class, 'storeSlab'])->name("api.incentives.slabs.store{$nameSuffix}");
        Route::post('/incentives/bonuses', [StaffBonusesController::class, 'store'])->name("api.incentives.bonuses.store{$nameSuffix}");
    });

    Route::middleware('permission:incentives.edit')->group(function () use ($nameSuffix): void {
        Route::get('/incentives/settings', [IncentiveSettingsController::class, 'show'])->name("api.incentives.settings.show{$nameSuffix}");
        Route::put('/incentives/settings', [IncentiveSettingsController::class, 'update'])->name("api.incentives.settings.update{$nameSuffix}");
        Route::put('/incentives/slabs/{incentiveSlab}', [IncentiveSettingsController::class, 'updateSlab'])->whereNumber('incentiveSlab')->name("api.incentives.slabs.update{$nameSuffix}");
        Route::get('/incentives/targets', [IncentiveTargetsController::class, 'index'])->name("api.incentives.targets.index{$nameSuffix}");
        Route::post('/incentives/targets', [IncentiveTargetsController::class, 'store'])->name("api.incentives.targets.store{$nameSuffix}");
        Route::post('/incentives/targets/copy', [IncentiveTargetsController::class, 'copy'])->name("api.incentives.targets.copy{$nameSuffix}");
        Route::put('/incentives/bonuses/{staffBonus}', [StaffBonusesController::class, 'update'])->whereNumber('staffBonus')->name("api.incentives.bonuses.update{$nameSuffix}");
    });

    Route::middleware('permission:incentives.delete')->group(function () use ($nameSuffix): void {
        Route::delete('/incentives/slabs/{incentiveSlab}', [IncentiveSettingsController::class, 'destroySlab'])->whereNumber('incentiveSlab')->name("api.incentives.slabs.destroy{$nameSuffix}");
        Route::delete('/incentives/bonuses/{staffBonus}', [StaffBonusesController::class, 'destroy'])->whereNumber('staffBonus')->name("api.incentives.bonuses.destroy{$nameSuffix}");
    });
};

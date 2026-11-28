<?php

use App\Http\Controllers\Api\V1\ReportsController;
use Illuminate\Support\Facades\Route;

return function (string $nameSuffix): void {
    Route::middleware('permission:dashboard.view')->group(function () use ($nameSuffix): void {
        Route::get('/reports/sales', [ReportsController::class, 'sales'])->name("api.reports.sales{$nameSuffix}");
        Route::get('/reports/day-book', [ReportsController::class, 'dayBook'])->name("api.reports.dayBook{$nameSuffix}");
        Route::get('/reports/expense-summary', [ReportsController::class, 'expenseSummary'])->name("api.reports.expenseSummary{$nameSuffix}");
        Route::get('/reports/gst', [ReportsController::class, 'gst'])->name("api.reports.gst{$nameSuffix}");
    });

    Route::middleware('permission:reports.consolidated.view')->group(function () use ($nameSuffix): void {
        Route::get('/reports/consolidated', [ReportsController::class, 'consolidated'])->name("api.reports.consolidated{$nameSuffix}");
    });
};

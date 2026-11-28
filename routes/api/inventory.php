<?php

use App\Http\Controllers\Api\V1\InventoryCategoriesController;
use App\Http\Controllers\Api\V1\InventoryLowStockController;
use App\Http\Controllers\Api\V1\InventoryProductsController;
use App\Http\Controllers\Api\V1\InventoryStockAdjustmentsController;
use App\Http\Controllers\Api\V1\InventoryStockCountsController;
use App\Http\Controllers\Api\V1\InventoryStockPurchasesController;
use Illuminate\Support\Facades\Route;

return function (string $nameSuffix): void {
    Route::middleware('permission:inventory.view')->group(function () use ($nameSuffix): void {
        Route::get('/products', [InventoryProductsController::class, 'index'])->name("api.inventory.products.index{$nameSuffix}");
        Route::get('/products/{productId}', [InventoryProductsController::class, 'show'])->name("api.inventory.products.show{$nameSuffix}");
        Route::get('/inventory-categories', [InventoryCategoriesController::class, 'index'])->name("api.inventory.categories.index{$nameSuffix}");
        Route::get('/stock-purchases', [InventoryStockPurchasesController::class, 'index'])->name("api.inventory.purchases.index{$nameSuffix}");
        Route::get('/stock-counts', [InventoryStockCountsController::class, 'index'])->name("api.inventory.counts.index{$nameSuffix}");
        Route::get('/inventory/low-stock', [InventoryLowStockController::class, 'index'])->name("api.inventory.lowStock.index{$nameSuffix}");
    });

    Route::middleware('permission:inventory.create')->group(function () use ($nameSuffix): void {
        Route::post('/products', [InventoryProductsController::class, 'store'])->name("api.inventory.products.store{$nameSuffix}");
        Route::post('/inventory-categories', [InventoryCategoriesController::class, 'store'])->name("api.inventory.categories.store{$nameSuffix}");
        Route::post('/stock-purchases', [InventoryStockPurchasesController::class, 'store'])->name("api.inventory.purchases.store{$nameSuffix}");
    });

    Route::middleware('permission:inventory.edit')->group(function () use ($nameSuffix): void {
        Route::put('/products/{productId}', [InventoryProductsController::class, 'update'])->name("api.inventory.products.update{$nameSuffix}");
        Route::post('/products/{productId}/stock-adjustments', [InventoryStockAdjustmentsController::class, 'store'])->name("api.inventory.adjustments.store{$nameSuffix}");
        Route::post('/stock-counts', [InventoryStockCountsController::class, 'store'])->name("api.inventory.counts.store{$nameSuffix}");
        Route::put('/inventory-categories/{categoryId}', [InventoryCategoriesController::class, 'update'])->name("api.inventory.categories.update{$nameSuffix}");
    });

    Route::middleware('permission:inventory.delete')->group(function () use ($nameSuffix): void {
        Route::delete('/products/{productId}', [InventoryProductsController::class, 'destroy'])->name("api.inventory.products.destroy{$nameSuffix}");
        Route::delete('/inventory-categories/{categoryId}', [InventoryCategoriesController::class, 'destroy'])->name("api.inventory.categories.destroy{$nameSuffix}");
    });
};

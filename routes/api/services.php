<?php

use App\Http\Controllers\Api\V1\ServiceCategoriesController;
use App\Http\Controllers\Api\V1\ServiceProductsController;
use App\Http\Controllers\Api\V1\ServicesController;
use Illuminate\Support\Facades\Route;

return function (string $nameSuffix): void {
    Route::middleware('permission:services.view')->group(function () use ($nameSuffix): void {
        Route::get('/services', [ServicesController::class, 'index'])->name("api.services.index{$nameSuffix}");
        Route::get('/service-categories', [ServiceCategoriesController::class, 'index'])->name("api.serviceCategories.index{$nameSuffix}");
        Route::get('/services/{service}', [ServicesController::class, 'show'])->whereNumber('service')->name("api.services.show{$nameSuffix}");
    });

    Route::middleware('permission:services.create|services.edit')->group(function () use ($nameSuffix): void {
        Route::get('/services/options', [ServicesController::class, 'options'])->name("api.services.options{$nameSuffix}");
    });

    Route::middleware('permission:services.create')->group(function () use ($nameSuffix): void {
        Route::post('/services', [ServicesController::class, 'store'])->name("api.services.store{$nameSuffix}");
        Route::post('/service-categories', [ServiceCategoriesController::class, 'store'])->name("api.serviceCategories.store{$nameSuffix}");
    });

    Route::middleware('permission:services.edit')->group(function () use ($nameSuffix): void {
        Route::put('/services/{service}', [ServicesController::class, 'update'])->whereNumber('service')->name("api.services.update{$nameSuffix}");
        Route::post('/services/{service}/products', [ServiceProductsController::class, 'store'])->whereNumber('service')->name("api.services.products.store{$nameSuffix}");
        Route::put('/services/{service}/products/{usage}', [ServiceProductsController::class, 'update'])->whereNumber(['service', 'usage'])->name("api.services.products.update{$nameSuffix}");
        Route::delete('/services/{service}/products/{usage}', [ServiceProductsController::class, 'destroy'])->whereNumber(['service', 'usage'])->name("api.services.products.destroy{$nameSuffix}");
        Route::put('/service-categories/{category}', [ServiceCategoriesController::class, 'update'])->whereNumber('category')->name("api.serviceCategories.update{$nameSuffix}");
    });

    Route::middleware('permission:services.delete')->group(function () use ($nameSuffix): void {
        Route::delete('/services/{service}', [ServicesController::class, 'destroy'])->whereNumber('service')->name("api.services.destroy{$nameSuffix}");
        Route::delete('/service-categories/{category}', [ServiceCategoriesController::class, 'destroy'])->whereNumber('category')->name("api.serviceCategories.destroy{$nameSuffix}");
    });
};

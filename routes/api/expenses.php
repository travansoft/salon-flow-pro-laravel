<?php

use App\Http\Controllers\Api\V1\ExpenseCategoriesController;
use App\Http\Controllers\Api\V1\ExpensesController;
use Illuminate\Support\Facades\Route;

return function (string $nameSuffix): void {
    Route::middleware('permission:expenses.view')->group(function () use ($nameSuffix): void {
        Route::get('/expenses', [ExpensesController::class, 'index'])->name("api.expenses.index{$nameSuffix}");
        Route::get('/expenses/{expenseId}', [ExpensesController::class, 'show'])->whereNumber('expenseId')->name("api.expenses.show{$nameSuffix}");
        Route::get('/expense-categories', [ExpenseCategoriesController::class, 'index'])->name("api.expenseCategories.index{$nameSuffix}");
    });

    Route::middleware('permission:expenses.create')->group(function () use ($nameSuffix): void {
        Route::post('/expenses', [ExpensesController::class, 'store'])->name("api.expenses.store{$nameSuffix}");
        Route::post('/expense-categories', [ExpenseCategoriesController::class, 'store'])->name("api.expenseCategories.store{$nameSuffix}");
    });

    Route::middleware('permission:expenses.edit')->group(function () use ($nameSuffix): void {
        Route::put('/expenses/{expenseId}', [ExpensesController::class, 'update'])->whereNumber('expenseId')->name("api.expenses.update{$nameSuffix}");
        Route::put('/expense-categories/{category}', [ExpenseCategoriesController::class, 'update'])->whereNumber('category')->name("api.expenseCategories.update{$nameSuffix}");
    });

    Route::middleware('permission:expenses.delete')->group(function () use ($nameSuffix): void {
        Route::delete('/expenses/{expenseId}', [ExpensesController::class, 'destroy'])->whereNumber('expenseId')->name("api.expenses.destroy{$nameSuffix}");
        Route::delete('/expense-categories/{category}', [ExpenseCategoriesController::class, 'destroy'])->whereNumber('category')->name("api.expenseCategories.destroy{$nameSuffix}");
    });
};

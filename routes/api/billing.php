<?php

use App\Http\Controllers\Api\V1\BillDraftsController;
use App\Http\Controllers\Api\V1\BillGstCorrectionsController;
use App\Http\Controllers\Api\V1\BillingReferenceController;
use App\Http\Controllers\Api\V1\BillsController;
use Illuminate\Support\Facades\Route;

return function (string $nameSuffix): void {
    Route::middleware('permission:billing.view')->group(function () use ($nameSuffix): void {
        Route::get('/bills', [BillsController::class, 'index'])->name("api.billing.index{$nameSuffix}");
        Route::get('/bills/{billId}', [BillsController::class, 'show'])->whereNumber('billId')->name("api.billing.show{$nameSuffix}");
        Route::get('/bills/{billId}/receipt', [BillsController::class, 'receipt'])->whereNumber('billId')->name("api.billing.receipt{$nameSuffix}");
    });

    Route::middleware('permission:billing.create')->group(function () use ($nameSuffix): void {
        Route::get('/billing/catalog', [BillingReferenceController::class, 'catalog'])->name("api.billing.catalog{$nameSuffix}");
        Route::get('/billing/staff', [BillingReferenceController::class, 'staff'])->name("api.billing.staff{$nameSuffix}");
        Route::get('/billing/clients', [BillingReferenceController::class, 'clients'])->name("api.billing.clients{$nameSuffix}");
        Route::get('/billing/drafts', [BillDraftsController::class, 'index'])->name("api.billing.drafts.index{$nameSuffix}");
        Route::get('/billing/drafts/{draftId}', [BillDraftsController::class, 'show'])->whereNumber('draftId')->name("api.billing.drafts.show{$nameSuffix}");
        Route::post('/billing/drafts', [BillDraftsController::class, 'store'])->name("api.billing.drafts.store{$nameSuffix}");
        Route::put('/billing/drafts/{draftId}', [BillDraftsController::class, 'update'])->whereNumber('draftId')->name("api.billing.drafts.update{$nameSuffix}");
        Route::delete('/billing/drafts/{draftId}', [BillDraftsController::class, 'destroy'])->whereNumber('draftId')->name("api.billing.drafts.destroy{$nameSuffix}");
        Route::post('/bills', [BillsController::class, 'store'])->name("api.billing.store{$nameSuffix}");
        Route::post('/bills/{billId}/payments', [BillsController::class, 'recordPayment'])->whereNumber('billId')->name("api.billing.payments{$nameSuffix}");
    });

    Route::middleware('permission:billing.backfill')->group(function () use ($nameSuffix): void {
        Route::post('/bills/backfill', [BillsController::class, 'backfill'])->name("api.billing.backfill{$nameSuffix}");
    });

    Route::middleware('permission:billing.edit')->group(function () use ($nameSuffix): void {
        Route::post('/bills/{billId}/refund', [BillsController::class, 'refund'])->whereNumber('billId')->name("api.billing.refund{$nameSuffix}");
        Route::put('/bills/{billId}/notes', [BillsController::class, 'updateNotes'])->whereNumber('billId')->name("api.billing.notes{$nameSuffix}");
    });

    Route::middleware('permission:billing.editBill')->group(function () use ($nameSuffix): void {
        Route::put('/bills/{billId}', [BillsController::class, 'update'])->whereNumber('billId')->name("api.billing.update{$nameSuffix}");
    });

    Route::middleware('permission:billing.correctGst')->group(function () use ($nameSuffix): void {
        Route::post('/bills/gst-correction', [BillGstCorrectionsController::class, 'store'])->name("api.billing.gstCorrection{$nameSuffix}");
    });

    Route::middleware('permission:billing.cancel')->group(function () use ($nameSuffix): void {
        Route::post('/bills/{billId}/cancel', [BillsController::class, 'cancel'])->whereNumber('billId')->name("api.billing.cancel{$nameSuffix}");
    });
};

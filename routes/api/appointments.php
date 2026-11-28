<?php

use App\Http\Controllers\Api\V1\AppointmentsController;
use App\Http\Controllers\Api\V1\ClientsController;
use App\Http\Controllers\Api\V1\TimeSlotsController;
use App\Http\Controllers\Api\V1\WalkInsController;
use Illuminate\Support\Facades\Route;

return function (string $nameSuffix): void {
    Route::middleware('permission:appointments.view')->group(function () use ($nameSuffix): void {
        Route::get('/appointments', [AppointmentsController::class, 'index'])->name("api.appointments.index{$nameSuffix}");
        Route::get('/appointments/options', [AppointmentsController::class, 'options'])->name("api.appointments.options{$nameSuffix}");
        Route::get('/appointments/time-slots', [TimeSlotsController::class, 'index'])->name("api.timeSlots.index{$nameSuffix}");
        Route::get('/walk-ins', [WalkInsController::class, 'index'])->name("api.walkIns.index{$nameSuffix}");
    });

    Route::middleware('permission:appointments.create')->group(function () use ($nameSuffix): void {
        Route::post('/appointments', [AppointmentsController::class, 'store'])->name("api.appointments.store{$nameSuffix}");
        Route::get('/appointments/clients', [ClientsController::class, 'searchForBooking'])->name("api.appointments.searchClients{$nameSuffix}");
        Route::post('/appointments/clients', [ClientsController::class, 'quickCreate'])->name("api.appointments.quickCreateClient{$nameSuffix}");
        Route::post('/appointments/time-slots', [TimeSlotsController::class, 'store'])->name("api.timeSlots.store{$nameSuffix}");
        Route::post('/walk-ins', [WalkInsController::class, 'store'])->name("api.walkIns.store{$nameSuffix}");
    });

    Route::middleware('permission:appointments.edit')->group(function () use ($nameSuffix): void {
        Route::put('/appointments/time-slots/{timeSlot}', [TimeSlotsController::class, 'update'])->name("api.timeSlots.update{$nameSuffix}");
        Route::put('/appointments/{appointment}/reschedule', [AppointmentsController::class, 'reschedule'])->name("api.appointments.reschedule{$nameSuffix}");
        Route::put('/appointments/{appointment}/cancel', [AppointmentsController::class, 'cancel'])->name("api.appointments.cancel{$nameSuffix}");
        Route::put('/appointments/{appointment}/no-show', [AppointmentsController::class, 'noShow'])->name("api.appointments.noShow{$nameSuffix}");
        Route::put('/walk-ins/{walkIn}/assign', [WalkInsController::class, 'assign'])->name("api.walkIns.assign{$nameSuffix}");
    });

    Route::middleware('permission:appointments.delete')->group(function () use ($nameSuffix): void {
        Route::delete('/appointments/time-slots/{timeSlot}', [TimeSlotsController::class, 'destroy'])->name("api.timeSlots.destroy{$nameSuffix}");
    });

    Route::middleware('permission:appointments.view')->group(function () use ($nameSuffix): void {
        Route::get('/appointments/{appointment}', [AppointmentsController::class, 'show'])->name("api.appointments.show{$nameSuffix}");
    });

    Route::middleware('permission:clients.view')->group(function () use ($nameSuffix): void {
        Route::get('/clients', [ClientsController::class, 'index'])->name("api.clients.index{$nameSuffix}");
        Route::get('/clients/{client}', [ClientsController::class, 'show'])->name("api.clients.show{$nameSuffix}");
    });

    Route::middleware('permission:clients.create')->group(function () use ($nameSuffix): void {
        Route::post('/clients', [ClientsController::class, 'store'])->name("api.clients.store{$nameSuffix}");
    });

    Route::middleware('permission:clients.edit')->group(function () use ($nameSuffix): void {
        Route::put('/clients/{client}', [ClientsController::class, 'update'])->name("api.clients.update{$nameSuffix}");
    });
};

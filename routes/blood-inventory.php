<?php

use App\Http\Controllers\BloodInventory\BloodInventoryController;
use App\Http\Controllers\BloodInventory\InventoryMutationController;
use App\Http\Controllers\BloodInventory\StockAlertController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:petugas_udd,admin'])
    ->prefix('udd/inventory')
    ->name('inventory.')
    ->group(function () {
        // Cold-chain blood units catalog (FEFO)
        Route::get('/units', [BloodInventoryController::class, 'index'])->name('units.index');
        Route::get('/units/create', [BloodInventoryController::class, 'create'])->name('units.create');
        Route::post('/units', [BloodInventoryController::class, 'store'])->name('units.store');
        Route::get('/units/{unit}', [BloodInventoryController::class, 'show'])
            ->whereNumber('unit')
            ->name('units.show');

        // Immutable stock outflow & status mutation ledger
        Route::get('/mutations', [InventoryMutationController::class, 'index'])->name('mutations.index');
        Route::get('/mutations/create', [InventoryMutationController::class, 'create'])->name('mutations.create');
        Route::post('/mutations', [InventoryMutationController::class, 'store'])->name('mutations.store');
        Route::get('/mutations/{mutation}', [InventoryMutationController::class, 'show'])
            ->whereNumber('mutation')
            ->name('mutations.show');

        // Minimum stock alerts (8x4 matrix), threshold configuration & IMLTD-cleared fast intake
        Route::get('/alerts', [StockAlertController::class, 'index'])->name('alerts.index');
        Route::put('/alerts/thresholds', [StockAlertController::class, 'updateThreshold'])->name('alerts.thresholds.update');
        Route::post('/alerts/intake', [StockAlertController::class, 'intakeCleared'])->name('alerts.intake');
    });

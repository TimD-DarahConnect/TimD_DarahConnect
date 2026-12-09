<?php

use App\Http\Controllers\BloodInventory\BloodInventoryController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:petugas_udd,admin'])
    ->prefix('udd/inventory')
    ->name('inventory.')
    ->group(function () {
        Route::get('/units', [BloodInventoryController::class, 'index'])->name('units.index');
        Route::get('/units/create', [BloodInventoryController::class, 'create'])->name('units.create');
        Route::post('/units', [BloodInventoryController::class, 'store'])->name('units.store');
        Route::get('/units/{unit}', [BloodInventoryController::class, 'show'])
            ->whereNumber('unit')
            ->name('units.show');
    });

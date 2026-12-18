<?php

use App\Http\Controllers\TransfusionHandover\BastHandoverController;
use App\Http\Controllers\TransfusionHandover\CrossmatchController;
use App\Http\Controllers\TransfusionHandover\RequestFulfillmentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:petugas_rs,petugas_udd,admin'])
    ->prefix('faskes/handovers')
    ->name('handovers.')
    ->group(function () {
        // Crossmatch testing
        Route::get('/crossmatches', [CrossmatchController::class, 'index'])->name('crossmatches.index');
        Route::get('/crossmatches/create', [CrossmatchController::class, 'create'])->name('crossmatches.create');
        Route::post('/crossmatches', [CrossmatchController::class, 'store'])->name('crossmatches.store');
        Route::get('/crossmatches/{crossmatch}', [CrossmatchController::class, 'show'])
            ->whereNumber('crossmatch')
            ->name('crossmatches.show');

        // BAST issuance (facility staff only)
        Route::get('/bast/create', [BastHandoverController::class, 'create'])->name('bast.create');
        Route::post('/bast', [BastHandoverController::class, 'store'])->name('bast.store');

        // Fulfillment sync & automatic request lifecycle closure actions (staff only)
        Route::post('/fulfillment/sweep', [RequestFulfillmentController::class, 'sweep'])->name('fulfillment.sweep');
        Route::post('/fulfillment/{bloodRequest}/sync', [RequestFulfillmentController::class, 'syncSingle'])
            ->whereNumber('bloodRequest')
            ->name('fulfillment.sync');
    });

// BAST & fulfillment progress visibility (staff + patient requester)
Route::middleware(['auth', 'role:petugas_rs,petugas_udd,admin,pencari_darah'])
    ->prefix('faskes/handovers')
    ->name('handovers.')
    ->group(function () {
        Route::get('/bast', [BastHandoverController::class, 'index'])->name('bast.index');
        Route::get('/bast/{bast}', [BastHandoverController::class, 'show'])
            ->whereNumber('bast')
            ->name('bast.show');
        Route::post('/bast/{bast}/confirm', [BastHandoverController::class, 'confirmSignature'])
            ->whereNumber('bast')
            ->name('bast.confirm');
        Route::get('/bast/{bast}/pdf', [BastHandoverController::class, 'downloadPdf'])
            ->whereNumber('bast')
            ->name('bast.pdf');

        Route::get('/fulfillment', [RequestFulfillmentController::class, 'index'])->name('fulfillment.index');
        Route::get('/fulfillment/{bloodRequest}', [RequestFulfillmentController::class, 'show'])
            ->whereNumber('bloodRequest')
            ->name('fulfillment.show');
    });

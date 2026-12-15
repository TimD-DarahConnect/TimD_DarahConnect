<?php

use App\Http\Controllers\InterFacilityTransfer\BloodTransferRequestController;
use Illuminate\Support\Facades\Route;

Route::prefix('transfers')
    ->name('transfers.')
    ->group(function () {
        Route::middleware(['auth', 'role:petugas_rs,admin'])->group(function () {
            Route::get('/create', [BloodTransferRequestController::class, 'create'])->name('create');
            Route::post('/', [BloodTransferRequestController::class, 'store'])->name('store');
            Route::patch('/{transfer}/cancel', [BloodTransferRequestController::class, 'cancel'])
                ->whereNumber('transfer')
                ->name('cancel');
        });

        Route::middleware(['auth', 'role:petugas_rs,petugas_udd,admin'])->group(function () {
            Route::get('/', [BloodTransferRequestController::class, 'index'])->name('index');
            Route::get('/{transfer}', [BloodTransferRequestController::class, 'show'])
                ->whereNumber('transfer')
                ->name('show');
        });
    });

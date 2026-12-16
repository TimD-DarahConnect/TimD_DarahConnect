<?php

use App\Http\Controllers\InterFacilityTransfer\BloodTransferRequestController;
use App\Http\Controllers\InterFacilityTransfer\TransferDispatchController;
use App\Http\Controllers\InterFacilityTransfer\TransferReceiptController;
use Illuminate\Support\Facades\Route;

Route::prefix('transfers')
    ->name('transfers.')
    ->group(function () {
        // BDRS hospital submission, cancellation & physical arrival digital receipt
        Route::middleware(['auth', 'role:petugas_rs,admin'])->group(function () {
            Route::get('/create', [BloodTransferRequestController::class, 'create'])->name('create');
            Route::post('/', [BloodTransferRequestController::class, 'store'])->name('store');
            Route::patch('/{transfer}/cancel', [BloodTransferRequestController::class, 'cancel'])
                ->whereNumber('transfer')
                ->name('cancel');

            Route::get('/{transfer}/receive', [TransferReceiptController::class, 'create'])
                ->whereNumber('transfer')
                ->name('receive.create');
            Route::post('/{transfer}/receive', [TransferReceiptController::class, 'store'])
                ->whereNumber('transfer')
                ->name('receive.store');
        });

        // UDD stock authorization, coolbox seal & cold-chain dispatch
        Route::middleware(['auth', 'role:petugas_udd,admin'])->group(function () {
            Route::get('/{transfer}/dispatch', [TransferDispatchController::class, 'create'])
                ->whereNumber('transfer')
                ->name('dispatch.create');
            Route::post('/{transfer}/dispatch', [TransferDispatchController::class, 'store'])
                ->whereNumber('transfer')
                ->name('dispatch.store');
            Route::patch('/{transfer}/reject', [TransferDispatchController::class, 'reject'])
                ->whereNumber('transfer')
                ->name('dispatch.reject');
        });

        // Shared visibility for BDRS, UDD, and Admin
        Route::middleware(['auth', 'role:petugas_rs,petugas_udd,admin'])->group(function () {
            Route::get('/', [BloodTransferRequestController::class, 'index'])->name('index');
            Route::get('/{transfer}', [BloodTransferRequestController::class, 'show'])
                ->whereNumber('transfer')
                ->name('show');
        });
    });

<?php

use App\Http\Controllers\DonorLoyalty\DonationHistoryController;
use App\Http\Controllers\DonorLoyalty\DonorCardController;
use App\Http\Controllers\DonorLoyalty\DonorMilestoneController;
use Illuminate\Support\Facades\Route;

Route::prefix('donor/loyalty')
    ->name('loyalty.')
    ->group(function () {
        Route::middleware(['auth', 'role:pendonor'])->group(function () {
            Route::get('/card', [DonorCardController::class, 'show'])->name('card');
            Route::post('/card/rotate-token', [DonorCardController::class, 'rotate'])->name('card.rotate');
            Route::get('/history', [DonationHistoryController::class, 'index'])->name('history');
            Route::get('/milestones', [DonorMilestoneController::class, 'index'])->name('milestones');
            Route::get('/milestones/{milestone}/certificate', [DonorMilestoneController::class, 'downloadCertificate'])
                ->whereNumber('milestone')
                ->name('milestones.certificate');
        });

        Route::middleware(['auth', 'role:petugas_udd,admin'])->group(function () {
            Route::post('/card/verify', [DonorCardController::class, 'verify'])->name('card.verify');
        });
    });

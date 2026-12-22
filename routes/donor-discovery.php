<?php

use App\Http\Controllers\DonorDiscovery\DonorDiscoveryController;
use Illuminate\Support\Facades\Route;

Route::prefix('donor/discovery')
    ->name('discovery.')
    ->group(function () {
        Route::get('/', [DonorDiscoveryController::class, 'index'])->name('index');
        Route::middleware(['auth', 'role:pendonor'])->group(function () {
            Route::get('/bookmarks', [DonorDiscoveryController::class, 'bookmarks'])->name('bookmarks');
            Route::post('/{bloodRequest}/bookmark', [DonorDiscoveryController::class, 'toggleBookmark'])
                ->whereNumber('bloodRequest')
                ->name('bookmark.toggle');
        });
        Route::get('/{bloodRequest}', [DonorDiscoveryController::class, 'show'])
            ->whereNumber('bloodRequest')
            ->name('show');
    });

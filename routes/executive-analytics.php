<?php

use App\Http\Controllers\ExecutiveAnalytics\ExecutiveAnalyticsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:petugas_udd,admin'])
    ->prefix('udd/analytics')
    ->name('analytics.')
    ->group(function () {
        Route::get('/', [ExecutiveAnalyticsController::class, 'index'])->name('index');
        Route::get('/feed', [ExecutiveAnalyticsController::class, 'feed'])->name('feed');
    });

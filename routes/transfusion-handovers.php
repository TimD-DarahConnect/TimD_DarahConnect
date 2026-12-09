<?php

use App\Http\Controllers\TransfusionHandover\CrossmatchController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:petugas_rs,petugas_udd,admin'])
    ->prefix('faskes/handovers')
    ->name('handovers.')
    ->group(function () {
        Route::get('/crossmatches', [CrossmatchController::class, 'index'])->name('crossmatches.index');
        Route::get('/crossmatches/create', [CrossmatchController::class, 'create'])->name('crossmatches.create');
        Route::post('/crossmatches', [CrossmatchController::class, 'store'])->name('crossmatches.store');
        Route::get('/crossmatches/{crossmatch}', [CrossmatchController::class, 'show'])
            ->whereNumber('crossmatch')
            ->name('crossmatches.show');
    });

<?php

use App\Http\Controllers\ClinicalDonation\PhysicalExaminationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:petugas_udd,admin'])
    ->prefix('udd/clinical')
    ->name('clinical.')
    ->group(function () {
        Route::get('/examinations', [PhysicalExaminationController::class, 'index'])->name('examinations.index');
        Route::post('/examinations/lookup', [PhysicalExaminationController::class, 'lookup'])->name('examinations.lookup');
        Route::get('/examinations/create', [PhysicalExaminationController::class, 'create'])->name('examinations.create');
        Route::post('/examinations', [PhysicalExaminationController::class, 'store'])->name('examinations.store');
        Route::get('/examinations/{examination}', [PhysicalExaminationController::class, 'show'])
            ->whereNumber('examination')
            ->name('examinations.show');
    });

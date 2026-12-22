<?php

use App\Http\Controllers\ExecutiveAnalytics\AuditReportController;
use App\Http\Controllers\ExecutiveAnalytics\ExecutiveAnalyticsController;
use App\Http\Controllers\ExecutiveAnalytics\OperationalKpiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:petugas_udd,admin'])
    ->prefix('udd/analytics')
    ->name('analytics.')
    ->group(function () {
        // Monthly supply vs demand dashboard
        Route::get('/', [ExecutiveAnalyticsController::class, 'index'])->name('index');
        Route::get('/feed', [ExecutiveAnalyticsController::class, 'feed'])->name('feed');

        // Operational KPI scorecard (response time, ABO fulfillment, screening failure)
        Route::get('/kpi', [OperationalKpiController::class, 'index'])->name('kpi');
        Route::get('/kpi/feed', [OperationalKpiController::class, 'feed'])->name('kpi.feed');

        // Multi-dimensional audit filter & official PDF / Excel (.xlsx) exports
        Route::get('/reports', [AuditReportController::class, 'index'])->name('reports');
        Route::get('/reports/export/pdf', [AuditReportController::class, 'exportPdf'])->name('reports.export.pdf');
        Route::get('/reports/export/excel', [AuditReportController::class, 'exportExcel'])->name('reports.export.excel');
    });

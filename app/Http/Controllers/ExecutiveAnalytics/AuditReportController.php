<?php

namespace App\Http\Controllers\ExecutiveAnalytics;

use App\Enums\BloodComponent;
use App\Exports\ExecutiveAnalytics\AuditReportWorkbookExport;
use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\Region;
use App\Services\ExecutiveAnalytics\AuditReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;

class AuditReportController extends Controller
{
    public function __construct(
        private readonly AuditReportService $reportService
    ) {}

    /**
     * Display the multi-dimensional executive audit filter & preview dashboard.
     */
    public function index(Request $request): View
    {
        $filters = $this->reportService->resolveFilters($request);
        $report = $this->reportService->buildAuditReport($filters);

        $regions = Region::orderBy('name')->get(['id', 'name', 'province']);
        $facilities = Facility::orderBy('type')->orderBy('name')->get(['id', 'name', 'code', 'type', 'region_id']);

        return view('executive-analytics.reports', [
            'report' => $report,
            'filters' => $filters,
            'regions' => $regions,
            'facilities' => $facilities,
            'components' => BloodComponent::cases(),
        ]);
    }

    /**
     * Export the filtered multi-dimensional executive audit summary as an official A4 Landscape PDF.
     */
    public function exportPdf(Request $request): Response
    {
        $filters = $this->reportService->resolveFilters($request);
        $report = $this->reportService->buildAuditReport($filters);

        $pdf = Pdf::loadView('executive-analytics.report-pdf', [
            'report' => $report,
            'generatedBy' => $request->user()?->name ?? 'Petugas UDD',
        ])->setPaper('a4', 'landscape');

        $filename = 'Laporan_Audit_DarahConnect_'.now()->format('Ymd_His').'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Export the filtered multi-dimensional executive audit dataset as a multi-sheet Excel (.xlsx) workbook.
     */
    public function exportExcel(Request $request): Response
    {
        $filters = $this->reportService->resolveFilters($request);
        $report = $this->reportService->buildAuditReport($filters);

        $tempDir = storage_path('framework/cache/laravel-excel');
        if (! File::isDirectory($tempDir)) {
            File::makeDirectory($tempDir, 0755, true);
        }

        $filename = 'Laporan_Audit_DarahConnect_'.now()->format('Ymd_His').'.xlsx';
        $binary = Excel::raw(new AuditReportWorkbookExport($report), ExcelFormat::XLSX);

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}

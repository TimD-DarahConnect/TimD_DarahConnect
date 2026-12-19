<?php

namespace App\Exports\ExecutiveAnalytics;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class AuditReportWorkbookExport implements WithMultipleSheets
{
    /**
     * @param  array<string, mixed>  $report
     */
    public function __construct(
        private readonly array $report
    ) {}

    /**
     * @return array<int, object>
     */
    public function sheets(): array
    {
        return [
            new AuditSummarySheetExport($this->report),
            new AuditRequestsSheetExport($this->report['requests']),
            new AuditInventorySheetExport($this->report['units']),
        ];
    }
}

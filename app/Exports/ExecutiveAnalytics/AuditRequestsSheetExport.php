<?php

namespace App\Exports\ExecutiveAnalytics;

use App\Models\BloodRequest;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AuditRequestsSheetExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles, WithTitle
{
    /**
     * @param  Collection<int, BloodRequest>  $requests
     */
    public function __construct(
        private readonly Collection $requests
    ) {}

    public function title(): string
    {
        return 'Permohonan Darurat';
    }

    public function collection(): Collection
    {
        return $this->requests;
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'Kode Permohonan',
            'Tanggal Dibuat',
            'Fasilitas Kesehatan',
            'Wilayah',
            'Nama Pasien',
            'Golongan Darah',
            'Komponen',
            'Kantong Dibutuhkan',
            'Kantong Terpenuhi',
            'Urgensi',
            'Status',
        ];
    }

    /**
     * @param  BloodRequest  $row
     * @return array<int, mixed>
     */
    public function map($row): array
    {
        return [
            $row->request_code,
            $row->created_at?->format('Y-m-d H:i'),
            $row->facility?->name ?? '-',
            $row->facility?->region?->name ?? '-',
            $row->patient_name,
            $row->blood_group_label,
            $row->component_type?->value ?? '-',
            (int) $row->bags_needed,
            (int) $row->bags_fulfilled,
            $row->urgency_level?->label() ?? '-',
            $row->status?->label() ?? '-',
        ];
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}

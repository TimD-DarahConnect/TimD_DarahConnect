<?php

namespace App\Exports\ExecutiveAnalytics;

use App\Models\BloodUnit;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AuditInventorySheetExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles, WithTitle
{
    /**
     * @param  Collection<int, BloodUnit>  $units
     */
    public function __construct(
        private readonly Collection $units
    ) {}

    public function title(): string
    {
        return 'Inventori Cold-Chain';
    }

    public function collection(): Collection
    {
        return $this->units;
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'Barcode Kantong',
            'Waktu Simpan',
            'Fasilitas UDD',
            'Wilayah',
            'Golongan Darah',
            'Komponen',
            'Volume (ml)',
            'Kedaluwarsa',
            'Lokasi Kulkas / Rak',
            'Suhu (°C)',
            'Ref. Lab IMLTD',
            'Status',
        ];
    }

    /**
     * @param  BloodUnit  $row
     * @return array<int, mixed>
     */
    public function map($row): array
    {
        return [
            $row->bag_barcode,
            $row->stored_at?->format('Y-m-d H:i'),
            $row->facility?->name ?? '-',
            $row->facility?->region?->name ?? '-',
            $row->blood_group_label,
            $row->component_type?->value ?? '-',
            (int) $row->volume_ml,
            $row->expires_at?->format('Y-m-d'),
            $row->storage_unit_code,
            number_format((float) $row->storage_temperature_c, 1),
            $row->imltd_lab_ref,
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

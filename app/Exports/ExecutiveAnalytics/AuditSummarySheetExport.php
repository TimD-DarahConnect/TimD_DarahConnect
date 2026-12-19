<?php

namespace App\Exports\ExecutiveAnalytics;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AuditSummarySheetExport implements FromArray, ShouldAutoSize, WithStyles, WithTitle
{
    /**
     * @param  array<string, mixed>  $report
     */
    public function __construct(
        private readonly array $report
    ) {}

    public function title(): string
    {
        return 'Ringkasan Audit';
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public function array(): array
    {
        $fl = $this->report['filter_labels'];
        $s = $this->report['summary'];

        $rows = [
            ['LAPORAN AUDIT EKSEKUTIF — DARAHCONNECT (EMERGENCY BLOOD NETWORK)'],
            ['Periode Laporan', $fl['period']],
            ['Wilayah', $fl['region']],
            ['Fasilitas Kesehatan', $fl['facility']],
            ['Komponen Darah', $fl['component']],
            ['Dicetak Pada', $this->report['generated_at']->translatedFormat('d M Y, H:i').' WIB'],
            [],
            ['RINGKASAN EKSEKUTIF', 'NILAI'],
            ['Total Permohonan Darurat', $s['total_requests']],
            ['Total Kebutuhan Kantong', $s['total_bags_needed']],
            ['Total Kantong Terpenuhi', $s['total_bags_fulfilled']],
            ['Rasio Pemenuhan (%)', $s['fulfillment_rate_pct'].'%'],
            ['Total Kantong Masuk Inventori', $s['total_units_stored']],
            ['Kantong Siap Pakai Saat Ini', $s['units_available_now']],
            ['Total Sesi Flebotomi Tercatat', $s['total_donations']],
            ['Total Mutasi Audit Stok', $s['total_mutations']],
            [],
            ['REKAPITULASI PER GOLONGAN DARAH (ABO / RHESUS)'],
            ['Golongan', 'Permohonan', 'Kantong Diminta', 'Kantong Terpenuhi', 'Rasio (%)', 'Unit Masuk Stok', 'Stok Tersedia', 'Sesi Donor'],
        ];

        foreach ($this->report['abo_summary'] as $abo) {
            $rows[] = [
                $abo['group'],
                $abo['requests_count'],
                $abo['bags_needed'],
                $abo['bags_fulfilled'],
                $abo['fulfillment_rate_pct'],
                $abo['units_stored'],
                $abo['units_available'],
                $abo['donations_count'],
            ];
        }

        $rows[] = [];
        $rows[] = ['REKAPITULASI PER KOMPONEN DARAH'];
        $rows[] = ['Kode', 'Nama Komponen', 'Kantong Diminta', 'Kantong Terpenuhi', 'Unit Masuk Stok', 'Stok Tersedia', 'Sesi Donor'];

        foreach ($this->report['component_summary'] as $comp) {
            $rows[] = [
                $comp['code'],
                $comp['label'],
                $comp['bags_needed'],
                $comp['bags_fulfilled'],
                $comp['units_stored'],
                $comp['units_available'],
                $comp['donations_count'],
            ];
        }

        return $rows;
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 13]],
            8 => ['font' => ['bold' => true]],
            18 => ['font' => ['bold' => true]],
            19 => ['font' => ['bold' => true]],
        ];
    }
}

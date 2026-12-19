@extends('layouts.app')

@section('title', 'Laporan & Ekspor Audit Resmi (PDF / Excel)')

@push('styles')
<style>
    .dc-analytics-tab {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.48rem 0.95rem;
        border-radius: 999px;
        font-size: 0.875rem;
        font-weight: 600;
        text-decoration: none;
        color: #475569;
        background: rgba(15, 23, 42, 0.04);
        transition: all 0.2s ease;
    }
    .dc-analytics-tab:hover {
        color: #0f172a;
        background: rgba(15, 23, 42, 0.08);
    }
    .dc-analytics-tab.active {
        color: #fff;
        background: #b91c1c;
        box-shadow: 0 6px 16px rgba(185, 28, 28, 0.22);
    }
</style>
@endpush

@section('content')
@php
    $summary = $report['summary'];
    $labels = $report['filter_labels'];
    $exportQuery = array_filter([
        'date_from' => $filters['date_from'],
        'date_to' => $filters['date_to'],
        'region_id' => $filters['region_id'],
        'facility_id' => $filters['facility_id'],
        'component_type' => $filters['component_type'],
    ], fn ($v) => $v !== null && $v !== '');
@endphp

<div class="container py-4 py-lg-5">
    <!-- Header & Export Actions -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-end justify-content-between gap-3 mb-4">
        <div>
            <nav aria-label="Breadcrumb" class="mb-2">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('analytics.index') }}" class="text-decoration-none text-secondary">Analitik Eksekutif</a></li>
                    <li class="breadcrumb-item active text-dark fw-medium" aria-current="page">Laporan &amp; Ekspor Audit</li>
                </ol>
            </nav>
            <h1 class="h3 fw-bold mb-1 tracking-tight">Laporan Analitik Multi-Dimensi &amp; Ekspor Audit</h1>
            <p class="text-secondary mb-0">
                Saring data operasional berdasarkan rentang tanggal, wilayah, fasilitas kesehatan, dan komponen darah, lalu ekspor ke dokumen <strong>PDF resmi</strong> atau spreadsheet <strong>Excel (.xlsx)</strong>.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('analytics.reports.export.pdf', $exportQuery) }}" class="btn btn-dc-primary btn-sm d-inline-flex align-items-center gap-2">
                <i class="bi bi-file-earmark-pdf-fill"></i>
                <span>Ekspor PDF Resmi</span>
            </a>
            <a href="{{ route('analytics.reports.export.excel', $exportQuery) }}" class="btn btn-success btn-sm d-inline-flex align-items-center gap-2 rounded-pill px-3">
                <i class="bi bi-file-earmark-excel-fill"></i>
                <span>Ekspor Excel (.xlsx)</span>
            </a>
        </div>
    </div>

    <!-- Analytics Module Tabs -->
    <div class="dc-card p-3 mb-4">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('analytics.index') }}" class="dc-analytics-tab">
                <i class="bi bi-graph-up-arrow"></i>
                <span>Tren Pasokan &amp; Permintaan</span>
            </a>
            <a href="{{ route('analytics.kpi') }}" class="dc-analytics-tab">
                <i class="bi bi-speedometer2"></i>
                <span>Scorecard KPI</span>
            </a>
            <a href="{{ route('analytics.reports', $exportQuery) }}" class="dc-analytics-tab active">
                <i class="bi bi-file-earmark-spreadsheet"></i>
                <span>Laporan &amp; Ekspor Audit</span>
            </a>
        </div>
    </div>

    <!-- Multi-Dimensional Filter Panel -->
    <form action="{{ route('analytics.reports') }}" method="GET" class="dc-card p-4 mb-4">
        <div class="dc-eyebrow mb-3">Filter Analitik Multi-Dimensi (Tersinkron Otomatis ke PDF &amp; Excel)</div>
        <div class="row g-3 align-items-end">
            <div class="col-sm-6 col-lg-2">
                <label for="date_from" class="form-label small fw-semibold">Dari Tanggal</label>
                <input type="date" name="date_from" id="date_from" value="{{ $filters['date_from'] }}" class="form-control form-control-sm dc-tabular">
            </div>
            <div class="col-sm-6 col-lg-2">
                <label for="date_to" class="form-label small fw-semibold">Sampai Tanggal</label>
                <input type="date" name="date_to" id="date_to" value="{{ $filters['date_to'] }}" class="form-control form-control-sm dc-tabular">
            </div>
            <div class="col-sm-6 col-lg-3">
                <label for="region_id" class="form-label small fw-semibold">Wilayah / Kota</label>
                <select name="region_id" id="region_id" class="form-select form-select-sm">
                    <option value="">Semua Wilayah</option>
                    @foreach ($regions as $reg)
                        <option value="{{ $reg->id }}" @selected($filters['region_id'] === $reg->id)>{{ $reg->name }} ({{ $reg->province }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-lg-3">
                <label for="facility_id" class="form-label small fw-semibold">Fasilitas Kesehatan (UDD/RS)</label>
                <select name="facility_id" id="facility_id" class="form-select form-select-sm">
                    <option value="">Semua Fasilitas Kesehatan</option>
                    @foreach ($facilities as $fac)
                        <option value="{{ $fac->id }}" @selected($filters['facility_id'] === $fac->id)>{{ $fac->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-lg-2">
                <label for="component_type" class="form-label small fw-semibold">Komponen Darah</label>
                <select name="component_type" id="component_type" class="form-select form-select-sm">
                    <option value="all" @selected($filters['component_type'] === 'all')>Semua Komponen</option>
                    @foreach ($components as $comp)
                        <option value="{{ $comp->value }}" @selected($filters['component_type'] === $comp->value)>{{ $comp->value }} — {{ $comp->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 pt-3 border-top">
            <div class="d-flex flex-wrap gap-2 small">
                <span class="dc-pill dc-pill-neutral"><i class="bi bi-calendar-range"></i> {{ $labels['period'] }}</span>
                <span class="dc-pill dc-pill-neutral"><i class="bi bi-geo-alt"></i> {{ $labels['region'] }}</span>
                <span class="dc-pill dc-pill-neutral"><i class="bi bi-building"></i> {{ $labels['facility'] }}</span>
                <span class="dc-pill dc-pill-neutral"><i class="bi bi-droplet"></i> {{ $labels['component'] }}</span>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('analytics.reports') }}" class="btn btn-dc-soft btn-sm">Reset Filter</a>
                <button type="submit" class="btn btn-dc-primary btn-sm">
                    <i class="bi bi-funnel-fill"></i> Terapkan Filter
                </button>
            </div>
        </div>
    </form>

    <!-- 4 Executive Audit KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="dc-card p-3 p-md-4 h-100">
                <div class="dc-caption">Permohonan Darurat</div>
                <div class="dc-title-1 dc-tabular mt-1 mb-0">{{ number_format($summary['total_requests']) }}</div>
                <div class="dc-caption mt-1 dc-tabular">Butuh {{ number_format($summary['total_bags_needed']) }} kantong</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="dc-card p-3 p-md-4 h-100">
                <div class="dc-caption">Rasio Pemenuhan</div>
                <div class="dc-title-1 dc-tabular text-success mt-1 mb-0">{{ number_format($summary['fulfillment_rate_pct'], 1) }}%</div>
                <div class="dc-caption mt-1 dc-tabular">{{ number_format($summary['total_bags_fulfilled']) }} kantong terpenuhi</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="dc-card p-3 p-md-4 h-100">
                <div class="dc-caption">Inventori Cold-Chain</div>
                <div class="dc-title-1 dc-tabular text-primary mt-1 mb-0">{{ number_format($summary['total_units_stored']) }}</div>
                <div class="dc-caption mt-1 dc-tabular">{{ number_format($summary['units_available_now']) }} kantong siap pakai</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="dc-card p-3 p-md-4 h-100">
                <div class="dc-caption">Donasi &amp; Mutasi Audit</div>
                <div class="dc-title-1 dc-tabular text-dark mt-1 mb-0">{{ number_format($summary['total_donations']) }}</div>
                <div class="dc-caption mt-1 dc-tabular">{{ number_format($summary['total_mutations']) }} entri mutasi tercatat</div>
            </div>
        </div>
    </div>

    <!-- ABO & Component Audit Summary Row -->
    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="dc-card p-4 h-100">
                <h2 class="h5 fw-bold mb-3">Rekapitulasi Audit 8 Golongan Darah (ABO / Rhesus)</h2>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 small dc-tabular">
                        <thead class="table-light text-secondary">
                            <tr>
                                <th>Gol.</th>
                                <th class="text-end">Kasus</th>
                                <th class="text-end">Butuh</th>
                                <th class="text-end">Terpenuhi</th>
                                <th class="text-end">Masuk Stok</th>
                                <th class="text-end">Tersedia</th>
                                <th class="text-end">Sesi Donor</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['abo_summary'] as $row)
                                <tr>
                                    <td class="fw-bold">{{ $row['group'] }}</td>
                                    <td class="text-end">{{ $row['requests_count'] }}</td>
                                    <td class="text-end">{{ $row['bags_needed'] }}</td>
                                    <td class="text-end text-success fw-semibold">{{ $row['bags_fulfilled'] }}</td>
                                    <td class="text-end">{{ $row['units_stored'] }}</td>
                                    <td class="text-end fw-semibold text-primary">{{ $row['units_available'] }}</td>
                                    <td class="text-end">{{ $row['donations_count'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="dc-card p-4 h-100">
                <h2 class="h5 fw-bold mb-3">Rekapitulasi Audit per Komponen Darah</h2>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0 small dc-tabular">
                        <thead class="table-light text-secondary">
                            <tr>
                                <th>Komponen</th>
                                <th class="text-end">Butuh</th>
                                <th class="text-end">Terpenuhi</th>
                                <th class="text-end">Masuk</th>
                                <th class="text-end">Tersedia</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['component_summary'] as $comp)
                                <tr>
                                    <td class="fw-bold">{{ $comp['code'] }}</td>
                                    <td class="text-end">{{ $comp['bags_needed'] }}</td>
                                    <td class="text-end text-success fw-semibold">{{ $comp['bags_fulfilled'] }}</td>
                                    <td class="text-end">{{ $comp['units_stored'] }}</td>
                                    <td class="text-end text-primary fw-semibold">{{ $comp['units_available'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-3 rounded-4 bg-light border mt-4 small text-secondary">
                    <i class="bi bi-file-earmark-spreadsheet-fill text-success me-1"></i>
                    Ekspor <strong>Excel (.xlsx)</strong> menghasilkan workbook <strong>3 lembar kerja (sheets)</strong>: <em>Ringkasan Audit</em>, <em>Permohonan Darurat</em>, dan <em>Inventori Cold-Chain</em>.
                </div>
            </div>
        </div>
    </div>

    <!-- Preview of Filtered Emergency Requests -->
    <div class="dc-card p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 fw-bold mb-0">Pratinjau Data Permohonan Darurat Terfilter ({{ $report['requests']->count() }} baris)</h2>
            <span class="dc-caption">Menampilkan maksimal 15 baris terbaru di layar (ekspor PDF/Excel memuat seluruh baris)</span>
        </div>
        @if ($report['requests']->isEmpty())
            <div class="p-4 rounded-4 bg-light text-center text-secondary small">
                Tidak ada data permohonan darah pada kombinasi filter ini.
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0 small">
                    <thead class="table-light text-secondary">
                        <tr>
                            <th>Kode</th>
                            <th>Tanggal</th>
                            <th>Faskes &amp; Wilayah</th>
                            <th>Pasien</th>
                            <th>Gol. &amp; Komponen</th>
                            <th class="text-end">Pemenuhan</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody class="dc-tabular">
                        @foreach ($report['requests']->take(15) as $req)
                            <tr>
                                <td class="fw-bold">{{ $req->request_code }}</td>
                                <td>{{ $req->created_at?->translatedFormat('d M Y') }}</td>
                                <td>{{ $req->facility?->name }} <span class="text-secondary">({{ $req->facility?->region?->name }})</span></td>
                                <td>{{ $req->patient_name }}</td>
                                <td><span class="badge bg-danger-subtle text-danger fw-bold">{{ $req->blood_group_label }}</span> {{ $req->component_type?->value }}</td>
                                <td class="text-end">{{ $req->bags_fulfilled }}/{{ $req->bags_needed }}</td>
                                <td><span class="dc-pill {{ $req->status->pillClass() }}">{{ $req->status->label() }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection

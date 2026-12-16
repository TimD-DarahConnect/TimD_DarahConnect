@extends('layouts.app')

@section('title', 'Scorecard Indikator Kinerja Operasional UDD')

@push('styles')
<style>
    .dc-chart-wrap {
        position: relative;
        width: 100%;
        height: 280px;
    }
    .dc-chart-wrap-sm {
        position: relative;
        width: 100%;
        height: 230px;
    }
    .dc-kpi-accent {
        width: 42px;
        height: 42px;
        border-radius: 14px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
    }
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
    $resp = $scorecard['response_metrics'];
    $abo = $scorecard['abo_fulfillment'];
    $scr = $scorecard['screening_metrics'];
    $scopeLabel = $scope === 'facility' && $staffFacility
        ? $staffFacility->name
        : 'Seluruh Jejaring UDD & RS';
    $gradeBadge = match ($scorecard['service_grade']) {
        'Sangat Baik' => 'bg-success-subtle text-success-emphasis border-success-subtle',
        'Baik' => 'bg-primary-subtle text-primary-emphasis border-primary-subtle',
        default => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
    };
@endphp

<div class="container py-4 py-lg-5">
    <!-- Breadcrumb & Header -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-end justify-content-between gap-3 mb-4">
        <div>
            <nav aria-label="Breadcrumb" class="mb-2">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('analytics.index') }}" class="text-decoration-none text-secondary">Analitik Eksekutif</a></li>
                    <li class="breadcrumb-item active text-dark fw-medium" aria-current="page">Scorecard KPI Operasional</li>
                </ol>
            </nav>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 tracking-tight">Panel Indikator Kinerja Operasional (KPI)</h1>
                <span class="dc-pill dc-pill-neutral">
                    <i class="bi bi-speedometer2 text-danger"></i>
                    {{ $scopeLabel }}
                </span>
                <span class="badge rounded-pill border {{ $gradeBadge }}">
                    Mutu: {{ $scorecard['service_grade'] }}
                </span>
            </div>
            <p class="text-secondary mb-0">
                Evaluasi mutu layanan UDD berdasarkan waktu respon pemenuhan darurat, rasio pemenuhan 8 golongan ABO/Rhesus, dan tingkat kegagalan skrining pra-donor ({{ $days }} hari terakhir).
            </p>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('analytics.kpi.feed', ['scope' => $scope, 'days' => $days]) }}" target="_blank" rel="noopener" class="btn btn-dc-secondary btn-sm d-inline-flex align-items-center gap-2">
                <i class="bi bi-braces"></i>
                <span>KPI JSON Feed</span>
            </a>
        </div>
    </div>

    <!-- Analytics Module Tabs & Controls -->
    <div class="dc-card p-3 mb-4">
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('analytics.index', ['scope' => $scope]) }}" class="dc-analytics-tab">
                    <i class="bi bi-graph-up-arrow"></i>
                    <span>Tren Pasokan &amp; Permintaan</span>
                </a>
                <a href="{{ route('analytics.kpi', ['scope' => $scope, 'days' => $days]) }}" class="dc-analytics-tab active">
                    <i class="bi bi-speedometer2"></i>
                    <span>Scorecard KPI</span>
                </a>
                @if (Route::has('analytics.reports'))
                    <a href="{{ route('analytics.reports') }}" class="dc-analytics-tab">
                        <i class="bi bi-file-earmark-spreadsheet"></i>
                        <span>Laporan &amp; Ekspor Audit</span>
                    </a>
                @endif
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="btn-group btn-group-sm" role="group" aria-label="Pilih Cakupan KPI">
                    @if ($staffFacility)
                        <a href="{{ route('analytics.kpi', ['scope' => 'facility', 'days' => $days]) }}"
                           class="btn {{ $scope === 'facility' ? 'btn-danger' : 'btn-outline-secondary' }}">
                            <i class="bi bi-building me-1"></i>Fasilitas Saya
                        </a>
                    @endif
                    <a href="{{ route('analytics.kpi', ['scope' => 'network', 'days' => $days]) }}"
                       class="btn {{ $scope === 'network' ? 'btn-danger' : 'btn-outline-secondary' }}">
                        <i class="bi bi-globe2 me-1"></i>Jejaring Nasional
                    </a>
                </div>

                <div class="btn-group btn-group-sm" role="group" aria-label="Pilih Rentang Hari">
                    @foreach ([30, 90, 180, 365] as $win)
                        <a href="{{ route('analytics.kpi', ['scope' => $scope, 'days' => $win]) }}"
                           class="btn {{ $days === $win ? 'btn-dark' : 'btn-outline-secondary' }}">
                            {{ $win }}H
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- 4 Operational KPI Scorecard Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="dc-card p-3 h-100">
                <div class="d-flex align-items-start justify-content-between mb-2">
                    <span class="dc-caption text-uppercase fw-semibold">Respon Verifikasi UDD</span>
                    <span class="dc-kpi-accent bg-primary-subtle text-primary">
                        <i class="bi bi-stopwatch-fill"></i>
                    </span>
                </div>
                <div class="d-flex align-items-baseline gap-2">
                    <span class="h2 fw-bold mb-0 dc-tabular">
                        {{ $resp['avg_verification_hours'] !== null ? number_format($resp['avg_verification_hours'], 1) : '—' }}
                    </span>
                    <span class="text-secondary small">jam</span>
                </div>
                <div class="dc-caption mt-2">
                    SLA &le; 6 jam: <strong class="text-success dc-tabular">{{ number_format($resp['sla_under_6h_pct'], 1) }}%</strong> ({{ $resp['verified_sample'] }} kasus)
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="dc-card p-3 h-100">
                <div class="d-flex align-items-start justify-content-between mb-2">
                    <span class="dc-caption text-uppercase fw-semibold">Waktu Respon Pemenuhan</span>
                    <span class="dc-kpi-accent bg-info-subtle text-info-emphasis">
                        <i class="bi bi-lightning-charge-fill"></i>
                    </span>
                </div>
                <div class="d-flex align-items-baseline gap-2">
                    <span class="h2 fw-bold mb-0 dc-tabular">
                        {{ $resp['avg_fulfillment_hours'] !== null ? number_format($resp['avg_fulfillment_hours'], 1) : '—' }}
                    </span>
                    <span class="text-secondary small">jam</span>
                </div>
                <div class="dc-caption mt-2">
                    Pledge pendonor pertama:
                    <strong class="text-dark dc-tabular">
                        {{ $resp['avg_first_pledge_hours'] !== null ? number_format($resp['avg_first_pledge_hours'], 1) . ' jam' : '—' }}
                    </strong>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="dc-card p-3 h-100">
                <div class="d-flex align-items-start justify-content-between mb-2">
                    <span class="dc-caption text-uppercase fw-semibold">Rasio Pemenuhan ABO</span>
                    <span class="dc-kpi-accent bg-success-subtle text-success">
                        <i class="bi bi-check2-all"></i>
                    </span>
                </div>
                <div class="d-flex align-items-baseline gap-2">
                    <span class="h2 fw-bold mb-0 dc-tabular">{{ number_format($abo['overall_rate_pct'], 1) }}%</span>
                </div>
                <div class="dc-caption mt-2 dc-tabular">
                    <strong class="text-dark">{{ number_format($abo['total_bags_fulfilled']) }}</strong> terpenuhi dari
                    <strong class="text-dark">{{ number_format($abo['total_bags_needed']) }}</strong> kantong
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="dc-card p-3 h-100">
                <div class="d-flex align-items-start justify-content-between mb-2">
                    <span class="dc-caption text-uppercase fw-semibold">Gagal Skrining Pra-Donor</span>
                    <span class="dc-kpi-accent bg-danger-subtle text-danger">
                        <i class="bi bi-clipboard2-x-fill"></i>
                    </span>
                </div>
                <div class="d-flex align-items-baseline gap-2">
                    <span class="h2 fw-bold mb-0 dc-tabular text-danger">{{ number_format($scr['combined_failure_rate_pct'], 1) }}%</span>
                </div>
                <div class="dc-caption mt-2 dc-tabular">
                    Fisik: <strong>{{ number_format($scr['physical_failure_rate_pct'], 1) }}%</strong> &middot;
                    Anamnesis: <strong>{{ number_format($scr['anamnesis_failure_rate_pct'], 1) }}%</strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Row 1: ABO / Rhesus Fulfillment Ratio Table + Bar Chart -->
    <div class="row g-4 mb-4">
        <div class="col-12 col-lg-7">
            <div class="dc-card p-4 h-100">
                <div class="mb-3">
                    <h2 class="h5 fw-bold mb-1">Rasio Pemenuhan per Golongan Darah (ABO &amp; Rhesus)</h2>
                    <p class="dc-caption mb-0">Perbandingan kantong terpenuhi terhadap kebutuhan permohonan darurat pada tiap golongan darah.</p>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light small text-secondary">
                            <tr>
                                <th>Gol.</th>
                                <th class="text-end">Kasus</th>
                                <th class="text-end">Butuh</th>
                                <th class="text-end">Terpenuhi</th>
                                <th style="width: 34%;">Progres Pemenuhan</th>
                                <th class="text-end">Status</th>
                            </tr>
                        </thead>
                        <tbody class="small dc-tabular">
                            @foreach ($abo['rows'] as $row)
                                @php
                                    $barColor = match ($row['status']) {
                                        'Optimal' => 'bg-success',
                                        'Perlu Perhatian' => 'bg-warning',
                                        'Kritis' => 'bg-danger',
                                        default => 'bg-secondary',
                                    };
                                    $pillClass = match ($row['status']) {
                                        'Optimal' => 'bg-success-subtle text-success-emphasis',
                                        'Perlu Perhatian' => 'bg-warning-subtle text-warning-emphasis',
                                        'Kritis' => 'bg-danger-subtle text-danger-emphasis',
                                        default => 'bg-light text-secondary border',
                                    };
                                @endphp
                                <tr>
                                    <td class="fw-bold">{{ $row['group'] }}</td>
                                    <td class="text-end">{{ $row['requests_count'] }}</td>
                                    <td class="text-end">{{ $row['bags_needed'] }}</td>
                                    <td class="text-end fw-semibold text-success">{{ $row['bags_fulfilled'] }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress flex-grow-1" style="height: 8px;">
                                                <div class="progress-bar {{ $barColor }}" role="progressbar" style="width: {{ min(100, $row['fulfillment_rate_pct']) }}%"></div>
                                            </div>
                                            <span class="fw-semibold" style="min-width: 3rem; text-align: right;">
                                                {{ $row['has_demand'] ? number_format($row['fulfillment_rate_pct'], 0) . '%' : '—' }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <span class="badge rounded-pill {{ $pillClass }}">{{ $row['status'] }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="dc-card p-4 h-100">
                <div class="mb-3">
                    <h2 class="h5 fw-bold mb-1">Grafik Rasio Pemenuhan (%)</h2>
                    <p class="dc-caption mb-0">Visualisasi tingkat pemenuhan antar-golongan darah untuk prioritas kampanye donor.</p>
                </div>
                <div class="dc-chart-wrap">
                    <canvas id="aboFulfillmentChart" aria-label="Grafik persentase pemenuhan per golongan darah ABO dan Rhesus" role="img"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Row 2: Screening Failure Breakdown & Top Deferral Causes -->
    <div class="row g-4">
        <div class="col-12 col-lg-5">
            <div class="dc-card p-4 h-100 d-flex flex-column">
                <div class="mb-3">
                    <h2 class="h5 fw-bold mb-1">Komposisi Hasil Skrining Pra-Donor</h2>
                    <p class="dc-caption mb-0">Perbandingan pendonor lolos vs tertunda pada pemeriksaan fisik lokasi &amp; anamnesis mandiri.</p>
                </div>
                <div class="dc-chart-wrap-sm mb-3">
                    <canvas id="screeningOutcomeChart" aria-label="Grafik komposisi hasil skrining pra-donor" role="img"></canvas>
                </div>
                <div class="mt-auto border-top pt-3 small dc-tabular">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-secondary">Pemeriksaan Fisik Lokasi (Lolos / Tunda)</span>
                        <strong><span class="text-success">{{ $scr['physical_eligible'] }}</span> / <span class="text-danger">{{ $scr['physical_deferred'] }}</span></strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-secondary">Anamnesis Mandiri Booking (Lolos / Tunda)</span>
                        <strong><span class="text-success">{{ $scr['anamnesis_passed'] }}</span> / <span class="text-warning-emphasis">{{ $scr['anamnesis_failed'] }}</span></strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-7">
            <div class="dc-card p-4 h-100">
                <div class="mb-3">
                    <h2 class="h5 fw-bold mb-1">Faktor Penyebab Kegagalan Skrining Terbanyak</h2>
                    <p class="dc-caption mb-0">Analisis akar penyebab penundaan pendonor sebagai dasar edukasi pra-donor masyarakat.</p>
                </div>

                @if (empty($scr['top_failure_reasons']))
                    <div class="p-4 rounded-4 bg-light text-center text-secondary small">
                        <i class="bi bi-check-circle-fill text-success fs-3 d-block mb-2"></i>
                        Belum ada kasus penundaan skrining pra-donor pada periode {{ $days }} hari terakhir.
                    </div>
                @else
                    <div class="vstack gap-3">
                        @foreach ($scr['top_failure_reasons'] as $reason)
                            <div>
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="fw-semibold text-dark">{{ $reason['category'] }}</span>
                                    <span class="dc-tabular text-secondary">
                                        <strong class="text-danger">{{ $reason['count'] }}</strong> kasus ({{ number_format($reason['share_pct'], 1) }}%)
                                    </span>
                                </div>
                                <div class="progress" style="height: 9px;">
                                    <div class="progress-bar bg-danger" role="progressbar" style="width: {{ min(100, $reason['share_pct']) }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" crossorigin="anonymous"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof window.Chart === 'undefined') {
        return;
    }

    const aboData = @json($scorecard['abo_fulfillment']);
    const scrData = @json($scorecard['screening_metrics']);

    const aboCtx = document.getElementById('aboFulfillmentChart');
    if (aboCtx) {
        new Chart(aboCtx, {
            type: 'bar',
            data: {
                labels: aboData.chart_labels,
                datasets: [{
                    label: 'Rasio Pemenuhan (%)',
                    data: aboData.chart_rates,
                    backgroundColor: aboData.chart_rates.map(v => v >= 80 ? 'rgba(16, 185, 129, 0.85)' : (v >= 40 ? 'rgba(245, 158, 11, 0.85)' : 'rgba(220, 38, 38, 0.82)')),
                    borderRadius: 6
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { beginAtZero: true, max: 100, ticks: { callback: v => v + '%' } },
                    y: { grid: { display: false } }
                }
            }
        });
    }

    const scrCtx = document.getElementById('screeningOutcomeChart');
    if (scrCtx) {
        new Chart(scrCtx, {
            type: 'doughnut',
            data: {
                labels: ['Lolos Fisik UDD', 'Tunda Fisik UDD', 'Lolos Anamnesis', 'Tunda Anamnesis'],
                datasets: [{
                    data: [
                        scrData.physical_eligible,
                        scrData.physical_deferred,
                        scrData.anamnesis_passed,
                        scrData.anamnesis_failed
                    ],
                    backgroundColor: ['#10b981', '#dc2626', '#0284c7', '#f59e0b'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: {
                    legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 10 } }
                }
            }
        });
    }
});
</script>
@endpush

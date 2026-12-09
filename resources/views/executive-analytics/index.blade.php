@extends('layouts.app')

@section('title', 'Analitik Eksekutif Pasokan & Permintaan')

@push('styles')
<style>
    .dc-chart-wrap {
        position: relative;
        width: 100%;
        height: 310px;
    }
    .dc-chart-wrap-sm {
        position: relative;
        width: 100%;
        height: 245px;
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
    $summary = $analytics['summary'];
    $ratioPct = (float) ($summary['supply_demand_ratio_pct'] ?? 0);
    $ratioClass = $ratioPct >= 100
        ? 'bg-success-subtle text-success-emphasis border-success-subtle'
        : ($ratioPct >= 70
            ? 'bg-warning-subtle text-warning-emphasis border-warning-subtle'
            : 'bg-danger-subtle text-danger-emphasis border-danger-subtle');
    $ratioLabel = $ratioPct >= 100
        ? 'Surplus Terjaga'
        : ($ratioPct >= 70 ? 'Waspada Pasokan' : 'Butuh Mobilisasi Donor');
    $scopeLabel = $scope === 'facility' && $staffFacility
        ? $staffFacility->name
        : 'Seluruh Jejaring UDD & RS';
@endphp

<div class="container py-4 py-lg-5">
    <!-- Breadcrumb & Header -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-end justify-content-between gap-3 mb-4">
        <div>
            <nav aria-label="Breadcrumb" class="mb-2">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                    <li class="breadcrumb-item active text-dark fw-medium" aria-current="page">Analitik Eksekutif</li>
                </ol>
            </nav>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 tracking-tight">Analitik Pasokan &amp; Permintaan Darah</h1>
                <span class="dc-pill dc-pill-neutral">
                    <i class="bi bi-diagram-3-fill text-danger"></i>
                    {{ $scopeLabel }}
                </span>
            </div>
            <p class="text-secondary mb-0">
                Agregasi lintas-tabel antara permintaan darurat, inventori kantong <em>cold-chain</em>, dan aktivitas donor klinis selama {{ $months }} bulan terakhir.
            </p>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="button" id="btnRefreshAnalytics" class="btn btn-dc-secondary btn-sm d-inline-flex align-items-center gap-2">
                <i class="bi bi-arrow-clockwise" id="refreshIcon"></i>
                <span>Segarkan Data</span>
            </button>
            <a href="{{ route('analytics.feed', ['scope' => $scope, 'months' => $months]) }}" target="_blank" rel="noopener" class="btn btn-dc-secondary btn-sm d-inline-flex align-items-center gap-2">
                <i class="bi bi-braces"></i>
                <span>JSON Feed</span>
            </a>
        </div>
    </div>

    <!-- Module Sub-Navigation & Filter Bar -->
    <div class="dc-card p-3 mb-4">
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
            <!-- Forward-compatible Analytics Module Tabs -->
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('analytics.index', ['scope' => $scope, 'months' => $months]) }}" class="dc-analytics-tab active">
                    <i class="bi bi-graph-up-arrow"></i>
                    <span>Tren Pasokan &amp; Permintaan</span>
                </a>
                @if (Route::has('analytics.kpi'))
                    <a href="{{ route('analytics.kpi') }}" class="dc-analytics-tab">
                        <i class="bi bi-speedometer2"></i>
                        <span>Scorecard KPI</span>
                    </a>
                @endif
                @if (Route::has('analytics.reports'))
                    <a href="{{ route('analytics.reports') }}" class="dc-analytics-tab">
                        <i class="bi bi-file-earmark-spreadsheet"></i>
                        <span>Laporan &amp; Ekspor Audit</span>
                    </a>
                @endif
            </div>

            <!-- Scope & Horizon Controls -->
            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="btn-group btn-group-sm" role="group" aria-label="Pilih Cakupan Data">
                    @if ($staffFacility)
                        <a href="{{ route('analytics.index', ['scope' => 'facility', 'months' => $months]) }}"
                           class="btn {{ $scope === 'facility' ? 'btn-danger' : 'btn-outline-secondary' }}">
                            <i class="bi bi-building me-1"></i>Fasilitas Saya
                        </a>
                    @endif
                    <a href="{{ route('analytics.index', ['scope' => 'network', 'months' => $months]) }}"
                       class="btn {{ $scope === 'network' ? 'btn-danger' : 'btn-outline-secondary' }}">
                        <i class="bi bi-globe2 me-1"></i>Jejaring Nasional
                    </a>
                </div>

                <div class="btn-group btn-group-sm" role="group" aria-label="Pilih Rentang Bulan">
                    <a href="{{ route('analytics.index', ['scope' => $scope, 'months' => 6]) }}"
                       class="btn {{ $months === 6 ? 'btn-dark' : 'btn-outline-secondary' }}">
                        6 Bulan
                    </a>
                    <a href="{{ route('analytics.index', ['scope' => $scope, 'months' => 12]) }}"
                       class="btn {{ $months === 12 ? 'btn-dark' : 'btn-outline-secondary' }}">
                        12 Bulan
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- 4 Executive KPI Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="dc-card p-3 h-100">
                <div class="d-flex align-items-start justify-content-between mb-2">
                    <span class="dc-caption text-uppercase fw-semibold">Total Permintaan ({{ $months }} Bln)</span>
                    <span class="dc-kpi-accent bg-danger-subtle text-danger">
                        <i class="bi bi-heart-pulse-fill"></i>
                    </span>
                </div>
                <div class="d-flex align-items-baseline gap-2">
                    <span class="h2 fw-bold mb-0 dc-tabular" id="kpiTotalDemand">{{ number_format($summary['total_demand_bags']) }}</span>
                    <span class="text-secondary small">kantong</span>
                </div>
                <div class="dc-caption mt-2">
                    <span class="fw-semibold text-dark dc-tabular" id="kpiActiveRequests">{{ number_format($summary['active_emergency_requests']) }}</span>
                    permintaan darurat masih aktif saat ini
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="dc-card p-3 h-100">
                <div class="d-flex align-items-start justify-content-between mb-2">
                    <span class="dc-caption text-uppercase fw-semibold">Stok Siap Pakai</span>
                    <span class="dc-kpi-accent bg-success-subtle text-success">
                        <i class="bi bi-droplet-fill"></i>
                    </span>
                </div>
                <div class="d-flex align-items-baseline gap-2">
                    <span class="h2 fw-bold mb-0 dc-tabular" id="kpiSupplyAvailable">{{ number_format($summary['total_supply_available']) }}</span>
                    <span class="text-secondary small">kantong</span>
                </div>
                <div class="dc-caption mt-2">
                    <span class="fw-semibold text-dark dc-tabular" id="kpiReservedUnits">{{ number_format($summary['reserved_units']) }}</span> terpesan &middot;
                    <span class="fw-semibold text-warning-emphasis dc-tabular" id="kpiNearExpiry">{{ number_format($summary['near_expiry_units']) }}</span> mendekati kedaluwarsa
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="dc-card p-3 h-100">
                <div class="d-flex align-items-start justify-content-between mb-2">
                    <span class="dc-caption text-uppercase fw-semibold">Aktivitas Donor Klinis</span>
                    <span class="dc-kpi-accent bg-primary-subtle text-primary">
                        <i class="bi bi-activity"></i>
                    </span>
                </div>
                <div class="d-flex align-items-baseline gap-2">
                    <span class="h2 fw-bold mb-0 dc-tabular" id="kpiDonationsRecorded">{{ number_format($summary['total_donations_recorded']) }}</span>
                    <span class="text-secondary small">sesi</span>
                </div>
                <div class="dc-caption mt-2">
                    @if ($analytics['has_phlebotomy_table'])
                        Sumber: catatan penyadapan flebotomi terverifikasi
                    @else
                        Sumber: pemeriksaan fisik pendonor berstatus layak
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="dc-card p-3 h-100">
                <div class="d-flex align-items-start justify-content-between mb-2">
                    <span class="dc-caption text-uppercase fw-semibold">Rasio Cakupan Pasokan</span>
                    <span class="dc-kpi-accent bg-warning-subtle text-warning-emphasis">
                        <i class="bi bi-shield-check"></i>
                    </span>
                </div>
                <div class="d-flex align-items-baseline gap-2">
                    <span class="h2 fw-bold mb-0 dc-tabular" id="kpiCoverageRatio">{{ number_format($ratioPct, 1) }}%</span>
                </div>
                <div class="mt-2">
                    <span class="badge rounded-pill border {{ $ratioClass }}" id="kpiCoverageBadge">{{ $ratioLabel }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Primary Row: Monthly Combo Trend + Component Breakdown Doughnut -->
    <div class="row g-4 mb-4">
        <div class="col-12 col-lg-8">
            <div class="dc-card p-4 h-100">
                <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 mb-3">
                    <div>
                        <h2 class="h5 fw-bold mb-1">Tren Bulanan Pasokan vs Permintaan</h2>
                        <p class="dc-caption mb-0">Perbandingan kantong masuk (<em>intake</em>), kebutuhan darurat, pemenuhan, dan aktivitas donor bulanan.</p>
                    </div>
                    <span class="dc-pill dc-pill-neutral small">
                        <i class="bi bi-calendar3"></i>
                        {{ $months }} Bulan
                    </span>
                </div>
                <div class="dc-chart-wrap">
                    <canvas id="monthlySupplyDemandChart" aria-label="Grafik tren bulanan pasokan dibanding permintaan darah" role="img"></canvas>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="dc-card p-4 h-100 d-flex flex-column">
                <div class="mb-3">
                    <h2 class="h5 fw-bold mb-1">Komposisi Komponen Darah</h2>
                    <p class="dc-caption mb-0">Distribusi stok siap pakai berdasarkan jenis fraksi komponen (PRC, WB, TC, FFP).</p>
                </div>
                <div class="dc-chart-wrap-sm mb-3">
                    <canvas id="componentBreakdownChart" aria-label="Grafik komposisi stok per komponen darah" role="img"></canvas>
                </div>
                <div class="mt-auto border-top pt-3">
                    <div class="row g-2 small">
                        @foreach ($analytics['component_breakdown']['labels'] as $idx => $compLabel)
                            @php
                                $compSup = $analytics['component_breakdown']['supply'][$idx] ?? 0;
                                $compDem = $analytics['component_breakdown']['demand'][$idx] ?? 0;
                            @endphp
                            <div class="col-6">
                                <div class="p-2 rounded-3 bg-light d-flex align-items-center justify-content-between">
                                    <span class="fw-bold text-dark">{{ $compLabel }}</span>
                                    <span class="dc-tabular text-secondary">
                                        <strong class="text-success">{{ $compSup }}</strong> / {{ $compDem }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="dc-caption mt-2 text-end">Format: <strong class="text-success">Stok Tersedia</strong> / Sisa Kebutuhan Aktif</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Secondary Row: 8 Blood Group Balance Chart + Surplus/Deficit Matrix -->
    <div class="row g-4 mb-4">
        <div class="col-12 col-lg-7">
            <div class="dc-card p-4 h-100">
                <div class="mb-3">
                    <h2 class="h5 fw-bold mb-1">Keseimbangan 8 Golongan Darah (ABO &amp; Rhesus)</h2>
                    <p class="dc-caption mb-0">Membandingkan kantong siap pakai dengan sisa kebutuhan permintaan darurat aktif per golongan darah.</p>
                </div>
                <div class="dc-chart-wrap">
                    <canvas id="bloodGroupBalanceChart" aria-label="Grafik keseimbangan stok vs permintaan 8 golongan darah" role="img"></canvas>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="dc-card p-4 h-100">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h2 class="h5 fw-bold mb-1">Matriks Surplus / Defisit</h2>
                        <p class="dc-caption mb-0">Prioritas mobilisasi donor berdasarkan selisih bersih kantong.</p>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light small text-secondary">
                            <tr>
                                <th>Gol.</th>
                                <th class="text-end">Stok</th>
                                <th class="text-end">Butuh</th>
                                <th class="text-end">Selisih</th>
                                <th class="text-end">Status</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @foreach ($analytics['blood_group_balance']['matrix'] as $row)
                                @php
                                    $statusBadge = match ($row['status']) {
                                        'Defisit Kritis' => 'bg-danger-subtle text-danger-emphasis',
                                        'Stok Kosong' => 'bg-secondary-subtle text-secondary-emphasis',
                                        'Seimbang' => 'bg-warning-subtle text-warning-emphasis',
                                        default => 'bg-success-subtle text-success-emphasis',
                                    };
                                    $netFormatted = $row['net'] > 0 ? '+' . $row['net'] : (string) $row['net'];
                                    $netColor = $row['net'] < 0 ? 'text-danger fw-bold' : ($row['net'] > 0 ? 'text-success fw-bold' : 'text-secondary');
                                @endphp
                                <tr>
                                    <td class="fw-bold">{{ $row['group'] }}</td>
                                    <td class="text-end dc-tabular">{{ $row['supply'] }}</td>
                                    <td class="text-end dc-tabular">{{ $row['demand'] }}</td>
                                    <td class="text-end dc-tabular {{ $netColor }}">{{ $netFormatted }}</td>
                                    <td class="text-end">
                                        <span class="badge rounded-pill {{ $statusBadge }}">{{ $row['status'] }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Section: 7-Day Cross-Table Operational Log -->
    <div class="dc-card p-4">
        <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 mb-3">
            <div>
                <h2 class="h5 fw-bold mb-1">Aktivitas Operasional Lintas-Tabel (7 Hari Terakhir)</h2>
                <p class="dc-caption mb-0">Rekap harian gabungan permintaan darah, <em>intake</em> inventori kantong, dan sesi donor klinis.</p>
            </div>
            <span class="dc-caption" id="lastSyncedAt">
                Diperbarui: {{ now()->translatedFormat('d M Y, H:i') }} WIB
            </span>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light small text-secondary text-uppercase">
                    <tr>
                        <th>Tanggal</th>
                        <th class="text-end">Permintaan Masuk</th>
                        <th class="text-end">Kebutuhan (Kantong)</th>
                        <th class="text-end">Intake Stok Cold-Chain</th>
                        <th class="text-end">Aktivitas Donor Klinis</th>
                    </tr>
                </thead>
                <tbody id="dailyActivityBody">
                    @foreach ($analytics['daily_activity'] as $day)
                        <tr>
                            <td class="fw-medium">{{ $day['date_label'] }}</td>
                            <td class="text-end dc-tabular">{{ number_format($day['requests_count']) }}</td>
                            <td class="text-end dc-tabular">{{ number_format($day['demand_bags']) }}</td>
                            <td class="text-end dc-tabular text-success fw-semibold">{{ number_format($day['units_intake']) }}</td>
                            <td class="text-end dc-tabular text-primary fw-semibold">{{ number_format($day['donations_recorded']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" crossorigin="anonymous"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const initialAnalytics = @json($analytics);
    const feedUrl = @json(route('analytics.feed', ['scope' => $scope, 'months' => $months]));

    if (typeof window.Chart === 'undefined') {
        return;
    }

    Chart.defaults.font.family = '-apple-system, BlinkMacSystemFont, "SF Pro Text", "Segoe UI", Roboto, sans-serif';
    Chart.defaults.color = '#475569';

    // 1. Monthly Supply vs Demand Combo Chart
    const monthlyCtx = document.getElementById('monthlySupplyDemandChart');
    const monthlyChart = new Chart(monthlyCtx, {
        type: 'bar',
        data: {
            labels: initialAnalytics.monthly_trend.labels,
            datasets: [
                {
                    type: 'bar',
                    label: 'Pasokan Masuk (Kantong)',
                    data: initialAnalytics.monthly_trend.supply_bags,
                    backgroundColor: 'rgba(16, 185, 129, 0.78)',
                    borderColor: '#059669',
                    borderWidth: 1,
                    borderRadius: 8,
                    order: 2
                },
                {
                    type: 'bar',
                    label: 'Permintaan Darurat (Kantong)',
                    data: initialAnalytics.monthly_trend.demand_bags,
                    backgroundColor: 'rgba(220, 38, 38, 0.78)',
                    borderColor: '#b91c1c',
                    borderWidth: 1,
                    borderRadius: 8,
                    order: 2
                },
                {
                    type: 'line',
                    label: 'Permintaan Terpenuhi',
                    data: initialAnalytics.monthly_trend.fulfilled_bags,
                    borderColor: '#0284c7',
                    backgroundColor: 'rgba(2, 132, 199, 0.14)',
                    borderWidth: 2.5,
                    pointRadius: 4,
                    tension: 0.35,
                    fill: false,
                    order: 1
                },
                {
                    type: 'line',
                    label: 'Aktivitas Donor Klinis',
                    data: initialAnalytics.monthly_trend.donations_count,
                    borderColor: '#7c3aed',
                    borderDash: [5, 4],
                    borderWidth: 2,
                    pointRadius: 3.5,
                    tension: 0.35,
                    fill: false,
                    order: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 10 } }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0 },
                    grid: { color: 'rgba(148, 163, 184, 0.18)' }
                },
                x: {
                    grid: { display: false }
                }
            }
        }
    });

    // 2. Component Breakdown Doughnut Chart
    const componentCtx = document.getElementById('componentBreakdownChart');
    const componentChart = new Chart(componentCtx, {
        type: 'doughnut',
        data: {
            labels: initialAnalytics.component_breakdown.labels,
            datasets: [{
                label: 'Stok Tersedia',
                data: initialAnalytics.component_breakdown.supply,
                backgroundColor: ['#dc2626', '#ea580c', '#eab308', '#0284c7'],
                borderWidth: 2,
                borderColor: '#ffffff',
                hoverOffset: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '64%',
            plugins: {
                legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 10 } }
            }
        }
    });

    // 3. Blood Group Supply vs Demand Balance Chart
    const groupCtx = document.getElementById('bloodGroupBalanceChart');
    const groupChart = new Chart(groupCtx, {
        type: 'bar',
        data: {
            labels: initialAnalytics.blood_group_balance.labels,
            datasets: [
                {
                    label: 'Stok Siap Pakai',
                    data: initialAnalytics.blood_group_balance.supply,
                    backgroundColor: 'rgba(16, 185, 129, 0.82)',
                    borderRadius: 6
                },
                {
                    label: 'Sisa Kebutuhan Aktif',
                    data: initialAnalytics.blood_group_balance.demand,
                    backgroundColor: 'rgba(239, 68, 68, 0.82)',
                    borderRadius: 6
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 10 } }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0 },
                    grid: { color: 'rgba(148, 163, 184, 0.18)' }
                },
                x: {
                    grid: { display: false }
                }
            }
        }
    });

    // Dynamic JSON Feed Refresh
    const refreshBtn = document.getElementById('btnRefreshAnalytics');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', async function () {
            refreshBtn.disabled = true;
            try {
                const response = await fetch(feedUrl, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!response.ok) return;
                const payload = await response.json();
                const d = payload.data;
                if (!d) return;

                // Update KPI counters
                document.getElementById('kpiTotalDemand').textContent = Number(d.summary.total_demand_bags).toLocaleString('id-ID');
                document.getElementById('kpiActiveRequests').textContent = Number(d.summary.active_emergency_requests).toLocaleString('id-ID');
                document.getElementById('kpiSupplyAvailable').textContent = Number(d.summary.total_supply_available).toLocaleString('id-ID');
                document.getElementById('kpiReservedUnits').textContent = Number(d.summary.reserved_units).toLocaleString('id-ID');
                document.getElementById('kpiNearExpiry').textContent = Number(d.summary.near_expiry_units).toLocaleString('id-ID');
                document.getElementById('kpiDonationsRecorded').textContent = Number(d.summary.total_donations_recorded).toLocaleString('id-ID');
                document.getElementById('kpiCoverageRatio').textContent = Number(d.summary.supply_demand_ratio_pct).toFixed(1) + '%';

                // Update Monthly Chart
                monthlyChart.data.labels = d.monthly_trend.labels;
                monthlyChart.data.datasets[0].data = d.monthly_trend.supply_bags;
                monthlyChart.data.datasets[1].data = d.monthly_trend.demand_bags;
                monthlyChart.data.datasets[2].data = d.monthly_trend.fulfilled_bags;
                monthlyChart.data.datasets[3].data = d.monthly_trend.donations_count;
                monthlyChart.update();

                // Update Component Chart
                componentChart.data.labels = d.component_breakdown.labels;
                componentChart.data.datasets[0].data = d.component_breakdown.supply;
                componentChart.update();

                // Update Blood Group Balance Chart
                groupChart.data.labels = d.blood_group_balance.labels;
                groupChart.data.datasets[0].data = d.blood_group_balance.supply;
                groupChart.data.datasets[1].data = d.blood_group_balance.demand;
                groupChart.update();

                const syncedEl = document.getElementById('lastSyncedAt');
                if (syncedEl) {
                    syncedEl.textContent = 'Diperbarui baru saja (' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WIB)';
                }
            } finally {
                refreshBtn.disabled = false;
            }
        });
    }
});
</script>
@endpush

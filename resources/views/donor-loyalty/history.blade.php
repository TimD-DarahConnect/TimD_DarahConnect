@extends('layouts.app')

@section('title', 'Buku Log Riwayat Kesehatan Donasi')

@push('styles')
<style>
    .dc-vital-chart-wrap {
        position: relative;
        width: 100%;
        height: 270px;
    }
    @media print {
        header.dc-navbar, footer, .dc-no-print {
            display: none !important;
        }
        .dc-card {
            box-shadow: none !important;
            border: 1px solid #cbd5e1 !important;
        }
    }
</style>
@endpush

@section('content')
@php
    $summary = $log['summary'];
    $donations = $log['donations'];
    $examinations = $log['examinations'];
    $vitalTrend = $log['vital_trend'];
@endphp

<section class="py-4 py-lg-5">
    <div class="container">
        <!-- Header & Loyalty Sub-Navigation -->
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 dc-no-print">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb mb-0 dc-caption">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('loyalty.card') }}" class="text-decoration-none text-secondary">E-Donor Card</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Buku Log Kesehatan Donasi</li>
                    </ol>
                </nav>
                <div class="dc-eyebrow">Rekam Kemanusiaan &amp; Kesehatan Seumur Hidup</div>
                <h1 class="dc-title-1 mt-1 mb-1">Buku Log Riwayat Donasi Terverifikasi</h1>
                <p class="dc-caption mb-0">
                    Catatan resmi seluruh donasi darah Anda yang terverifikasi UDD PMI beserta tren tanda vital (Hemoglobin &amp; Tekanan Darah).
                    <span class="fw-semibold text-dark dc-tabular">&middot; {{ $card->card_number }}</span>
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('loyalty.card') }}" class="btn btn-dc-secondary btn-sm">
                    <i class="bi bi-person-vcard-fill"></i>
                    E-Donor Card
                </a>
                @if (Route::has('loyalty.milestones'))
                    <a href="{{ route('loyalty.milestones') }}" class="btn btn-dc-secondary btn-sm">
                        <i class="bi bi-award-fill text-danger"></i>
                        Milestone &amp; E-Sertifikat
                    </a>
                @endif
                <button type="button" onclick="window.print()" class="btn btn-dc-primary btn-sm">
                    <i class="bi bi-printer"></i>
                    Cetak Buku Log
                </button>
            </div>
        </div>

        <!-- Donor Recovery Readiness Strip -->
        <div class="dc-card p-3 p-md-4 mb-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <span class="dc-blood-badge" style="width: 3.3rem; height: 3.3rem; font-size: 1.2rem;">
                        {{ $donor->blood_group_label ?: '--' }}
                    </span>
                    <div>
                        <div class="fw-bold text-dark">{{ $donor->name }}</div>
                        <div class="dc-caption">
                            No. Induk Donor: <strong class="dc-tabular text-dark">{{ $card->card_number }}</strong>
                            @if ($donor->region)
                                &middot; {{ $donor->region->name }}
                            @endif
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="dc-pill {{ $readiness['ready'] ? 'dc-pill-success' : 'dc-pill-warning' }}">
                        <i class="bi {{ $readiness['ready'] ? 'bi-check-circle-fill' : 'bi-hourglass-split' }}"></i>
                        {{ $readiness['label'] }}
                    </span>
                    @if (! $readiness['ready'] && ! empty($readiness['eligible_date']))
                        <span class="dc-caption dc-tabular">
                            Jadwal layak berikutnya: <strong class="text-dark">{{ $readiness['eligible_date'] }}</strong>
                        </span>
                    @elseif ($readiness['ready'] && Route::has('bookings.schedules'))
                        <a href="{{ route('bookings.schedules') }}" class="btn btn-dc-soft btn-sm dc-no-print">
                            Pesan Jadwal Donor <i class="bi bi-arrow-right"></i>
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <!-- 4 Lifetime Impact & Health KPI Cards -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Donasi Terverifikasi</div>
                    <div class="dc-title-1 dc-tabular text-danger mt-1 mb-0">{{ $summary['total_donations'] }} <span class="fs-6 fw-normal text-secondary">kali</span></div>
                    <div class="dc-caption mt-1">Tercatat resmi oleh UDD PMI</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Total Volume Disumbangkan</div>
                    <div class="dc-title-1 dc-tabular text-dark mt-1 mb-0">{{ number_format($summary['total_volume_ml']) }} <span class="fs-6 fw-normal text-secondary">ml</span></div>
                    <div class="dc-caption mt-1 dc-tabular">Setara <strong class="text-dark">{{ number_format($summary['total_volume_liters'], 2) }} Liter</strong> darah</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Estimasi Jiwa Terbantu</div>
                    <div class="dc-title-1 dc-tabular text-success mt-1 mb-0">~{{ $summary['estimated_lives_saved'] }} <span class="fs-6 fw-normal text-secondary">jiwa</span></div>
                    <div class="dc-caption mt-1">1 kantong fraksi bantu 3 pasien</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Rata-Rata Hemoglobin (Hb)</div>
                    <div class="dc-title-1 dc-tabular text-primary mt-1 mb-0">
                        {{ $summary['average_hb'] !== null ? number_format($summary['average_hb'], 1) : '—' }}
                        @if ($summary['average_hb'] !== null)
                            <span class="fs-6 fw-normal text-secondary">g/dL</span>
                        @endif
                    </div>
                    <div class="dc-caption mt-1 dc-tabular">
                        Tensi terakhir: <strong class="text-dark">{{ $summary['latest_bp_label'] ?? 'Belum ada' }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Personal Health Vitals Trend Chart -->
        @if (! empty($vitalTrend['labels']))
            <div class="dc-card p-4 mb-4">
                <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 mb-3">
                    <div>
                        <div class="dc-eyebrow">Pemantauan Kesehatan Personal</div>
                        <h2 class="dc-title-3 mb-0 mt-1">Tren Kadar Hemoglobin &amp; Tekanan Darah Pra-Donor</h2>
                    </div>
                    <span class="dc-caption">Rentang Hb layak PMI: <strong class="text-dark">12.5 – 17.0 g/dL</strong></span>
                </div>
                <div class="dc-vital-chart-wrap">
                    <canvas id="donorVitalsChart" aria-label="Grafik tren hemoglobin dan tekanan darah pendonor" role="img"></canvas>
                </div>
            </div>
        @endif

        <!-- Verified Lifetime Donations Table -->
        <div class="dc-card p-4 mb-4">
            <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-3">
                <div>
                    <div class="dc-eyebrow">Arsip Resmi Flebotomi UDD</div>
                    <h2 class="dc-title-3 mb-0 mt-1">Riwayat Donasi Darah Terverifikasi</h2>
                </div>

                <form action="{{ route('loyalty.history') }}" method="GET" class="d-flex flex-wrap gap-2 dc-no-print">
                    <select name="year" class="form-select form-select-sm" style="width: auto;">
                        <option value="">Semua Tahun</option>
                        @foreach ($log['available_years'] as $yr)
                            <option value="{{ $yr }}" @selected($filters['year'] === $yr)>Tahun {{ $yr }}</option>
                        @endforeach
                    </select>
                    <select name="component" class="form-select form-select-sm" style="width: auto;">
                        <option value="all">Semua Komponen</option>
                        @foreach ($components as $comp)
                            <option value="{{ $comp->value }}" @selected($filters['component'] === $comp->value)>{{ $comp->value }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-dc-secondary btn-sm">
                        <i class="bi bi-funnel"></i> Filter
                    </button>
                    @if ($filters['year'] !== null || $filters['component'] !== 'all')
                        <a href="{{ route('loyalty.history') }}" class="btn btn-dc-soft btn-sm">Reset</a>
                    @endif
                </form>
            </div>

            @if ($donations->isEmpty())
                <div class="text-center py-5 text-secondary">
                    <i class="bi bi-droplet fs-1 d-block mb-2 opacity-50"></i>
                    <div class="fw-semibold text-dark">Belum ada riwayat donasi terverifikasi pada filter ini.</div>
                    <div class="dc-caption mt-1">Setelah Anda mendonor di UDD PMI, setiap catatan flebotomi akan muncul otomatis di buku log ini.</div>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light small text-secondary">
                            <tr>
                                <th>Tanggal &amp; Lokasi UDD</th>
                                <th>Kode &amp; Barcode Kantong</th>
                                <th>Komponen &amp; Volume</th>
                                <th>Tanda Vital Pra-Donor</th>
                                <th>Status Verifikasi UDD</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @foreach ($donations as $don)
                                <tr>
                                    <td>
                                        <div class="fw-bold dc-tabular text-dark">{{ $don->collected_at->translatedFormat('d M Y') }}</div>
                                        <div class="dc-caption">{{ $don->facility?->name }} &middot; {{ $don->collected_at->format('H:i') }} WIB</div>
                                    </td>
                                    <td class="dc-tabular">
                                        <div class="fw-semibold text-dark">{{ $don->bag_barcode }}</div>
                                        <div class="dc-caption">{{ $don->donation_code }}</div>
                                    </td>
                                    <td class="dc-tabular">
                                        <span class="badge rounded-pill bg-danger-subtle text-danger fw-bold me-1">{{ $don->component_type->value }}</span>
                                        <strong class="text-dark">{{ $don->volume_ml }} ml</strong>
                                        <div class="dc-caption">Petugas: {{ $don->phlebotomist?->name }}</div>
                                    </td>
                                    <td class="dc-tabular">
                                        @if ($don->physicalExamination)
                                            <div>TD <strong>{{ $don->physicalExamination->blood_pressure_label }}</strong></div>
                                            <div class="dc-caption">Hb {{ number_format($don->physicalExamination->hemoglobin_level, 1) }} g/dL &middot; BB {{ number_format($don->physicalExamination->weight_kg, 0) }} kg</div>
                                        @else
                                            <span class="text-secondary">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="dc-pill {{ $don->status->pillClass() }}">
                                            <i class="bi {{ $don->status->icon() }}"></i>
                                            {{ $don->status->label() }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Pre-Donor Physical Screening Health History -->
        <div class="dc-card p-4">
            <div class="mb-3">
                <div class="dc-eyebrow">Catatan Pemeriksaan Fisik Loket Kesehatan</div>
                <h2 class="dc-title-3 mb-0 mt-1">Riwayat Tanda Vital &amp; Skrining Pra-Donor ({{ $examinations->count() }})</h2>
            </div>

            @if ($examinations->isEmpty())
                <div class="p-3 rounded-4 bg-light text-secondary small">
                    Belum ada catatan pemeriksaan tanda vital pra-donor dari loket UDD PMI.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light small text-secondary">
                            <tr>
                                <th>Tanggal &amp; UDD</th>
                                <th>Tekanan Darah</th>
                                <th>Hemoglobin</th>
                                <th>Berat &amp; Suhu</th>
                                <th>Hasil Kelayakan</th>
                                <th>Catatan Medis</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @foreach ($examinations as $exam)
                                <tr>
                                    <td>
                                        <div class="fw-semibold dc-tabular text-dark">{{ $exam->examined_at->translatedFormat('d M Y, H:i') }}</div>
                                        <div class="dc-caption">{{ $exam->facility?->name }} &middot; {{ $exam->exam_code }}</div>
                                    </td>
                                    <td class="dc-tabular fw-semibold text-dark">{{ $exam->blood_pressure_label }}</td>
                                    <td class="dc-tabular fw-semibold {{ $exam->hemoglobin_level >= 12.5 && $exam->hemoglobin_level <= 17.0 ? 'text-success' : 'text-danger' }}">
                                        {{ number_format($exam->hemoglobin_level, 1) }} g/dL
                                    </td>
                                    <td class="dc-tabular">
                                        {{ number_format($exam->weight_kg, 0) }} kg &middot; {{ number_format($exam->body_temperature_c, 1) }} °C
                                    </td>
                                    <td>
                                        <span class="dc-pill {{ $exam->eligibility_status->pillClass() }}">
                                            <i class="bi {{ $exam->eligibility_status->icon() }}"></i>
                                            {{ $exam->eligibility_status->label() }}
                                        </span>
                                    </td>
                                    <td class="text-secondary">
                                        @if (! empty($exam->deferral_reasons))
                                            <div class="text-danger small">{{ $exam->deferral_reasons[0] }}</div>
                                        @else
                                            {{ $exam->clinical_notes ?: 'Kondisi fisik optimal.' }}
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</section>
@endsection

@push('scripts')
@if (! empty($vitalTrend['labels']))
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" crossorigin="anonymous"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const trend = @json($vitalTrend);
    const canvas = document.getElementById('donorVitalsChart');
    if (!canvas || typeof window.Chart === 'undefined') {
        return;
    }

    new Chart(canvas, {
        type: 'line',
        data: {
            labels: trend.labels,
            datasets: [
                {
                    label: 'Hemoglobin (g/dL)',
                    data: trend.hemoglobin,
                    yAxisID: 'yHb',
                    borderColor: '#dc2626',
                    backgroundColor: 'rgba(220, 38, 38, 0.12)',
                    borderWidth: 2.5,
                    pointRadius: 4,
                    tension: 0.35,
                    fill: true
                },
                {
                    label: 'Sistolik (mmHg)',
                    data: trend.systolic,
                    yAxisID: 'yBp',
                    borderColor: '#0284c7',
                    borderWidth: 2,
                    pointRadius: 3.5,
                    tension: 0.35
                },
                {
                    label: 'Diastolik (mmHg)',
                    data: trend.diastolic,
                    yAxisID: 'yBp',
                    borderColor: '#0f766e',
                    borderDash: [5, 4],
                    borderWidth: 2,
                    pointRadius: 3,
                    tension: 0.35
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
                yHb: {
                    type: 'linear',
                    position: 'left',
                    suggestedMin: 10,
                    suggestedMax: 18,
                    title: { display: true, text: 'Hb (g/dL)' },
                    grid: { color: 'rgba(148, 163, 184, 0.18)' }
                },
                yBp: {
                    type: 'linear',
                    position: 'right',
                    suggestedMin: 60,
                    suggestedMax: 150,
                    title: { display: true, text: 'Tensi (mmHg)' },
                    grid: { drawOnChartArea: false }
                }
            }
        }
    });
});
</script>
@endif
@endpush

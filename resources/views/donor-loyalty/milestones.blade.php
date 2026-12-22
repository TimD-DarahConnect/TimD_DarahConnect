@extends('layouts.app')

@section('title', 'Milestone Badge & E-Sertifikat Penghargaan')

@push('styles')
<style>
    .dc-milestone-medallion {
        width: 58px;
        height: 58px;
        border-radius: 18px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.6rem;
        color: #ffffff;
    }
    .dc-milestone-locked {
        opacity: 0.72;
        background: #f8fafc;
    }
</style>
@endpush

@section('content')
@php
    $next = $evaluation['next_milestone'];
@endphp

<section class="py-4 py-lg-5">
    <div class="container">
        <!-- Header & Loyalty Sub-Navigation -->
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb mb-0 dc-caption">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('loyalty.card') }}" class="text-decoration-none text-secondary">E-Donor Card</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Milestone &amp; E-Sertifikat</li>
                    </ol>
                </nav>
                <div class="dc-eyebrow">Program Apresiasi Pendonor Sukarela</div>
                <h1 class="dc-title-1 mt-1 mb-1">Milestone Badge &amp; E-Sertifikat Penghargaan</h1>
                <p class="dc-caption mb-0">
                    Lencana digital dan piagam penghargaan resmi PDF ber-QR verifikasi atas dedikasi donasi darah terverifikasi Anda.
                    <span class="fw-semibold text-dark dc-tabular">&middot; {{ $card->card_number }}</span>
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('loyalty.card') }}" class="btn btn-dc-secondary btn-sm">
                    <i class="bi bi-person-vcard-fill"></i>
                    E-Donor Card
                </a>
                <a href="{{ route('loyalty.history') }}" class="btn btn-dc-secondary btn-sm">
                    <i class="bi bi-journal-medical"></i>
                    Buku Log Donasi
                </a>
            </div>
        </div>

        <!-- Hero Progress Card -->
        <div class="dc-card p-4 p-md-5 mb-4" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 52%, #7f1d1d 100%); color: #ffffff;">
            <div class="row g-4 align-items-center">
                <div class="col-lg-7">
                    <div class="text-uppercase fw-bold small" style="letter-spacing: 0.1em; opacity: 0.82;">
                        Status Apresiasi Kemanusiaan
                    </div>
                    <h2 class="h3 fw-bold mt-1 mb-2">{{ $donor->name }}</h2>
                    <div class="d-flex flex-wrap gap-3 small mb-3" style="opacity: 0.92;">
                        <span><i class="bi bi-droplet-fill text-danger me-1"></i><strong class="dc-tabular">{{ $evaluation['verified_donations'] }}</strong> Donasi Terverifikasi</span>
                        <span><i class="bi bi-award-fill text-warning me-1"></i><strong class="dc-tabular">{{ $evaluation['earned_count'] }}/{{ $evaluation['total_tiers'] }}</strong> Lencana Diraih</span>
                        <span><i class="bi bi-heart-pulse-fill text-info me-1"></i>Estimasi <strong class="dc-tabular">~{{ $evaluation['estimated_lives_saved'] }}</strong> Jiwa Terbantu</span>
                    </div>

                    @if ($next)
                        <div class="p-3 rounded-4" style="background: rgba(255, 255, 255, 0.1);">
                            <div class="d-flex justify-content-between small mb-1">
                                <span>Target Berikutnya: <strong>{{ $next['title'] }} ({{ $next['tier'] }} Donasi)</strong></span>
                                <span class="dc-tabular">{{ number_format($next['progress_pct'], 0) }}%</span>
                            </div>
                            <div class="progress" style="height: 8px; background: rgba(255, 255, 255, 0.2);">
                                <div class="progress-bar bg-warning" role="progressbar" style="width: {{ min(100, $next['progress_pct']) }}%"></div>
                            </div>
                            <div class="small mt-2" style="opacity: 0.85;">
                                Tinggal <strong class="dc-tabular">{{ $next['remaining'] }}</strong> donasi terverifikasi lagi untuk membuka lencana <strong>{{ $next['title'] }}</strong> &amp; E-Sertifikat PDF!
                            </div>
                        </div>
                    @else
                        <div class="p-3 rounded-4" style="background: rgba(16, 185, 129, 0.2);">
                            <i class="bi bi-gem text-warning me-1"></i>
                            <strong>Luar Biasa!</strong> Anda telah meraih seluruh tingkatan tertinggi penghargaan pendonor sukarela DarahConnect.
                        </div>
                    @endif
                </div>

                <div class="col-lg-5 text-lg-end">
                    <div class="d-inline-block p-3 rounded-4 text-start" style="background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.16);">
                        <div class="small" style="opacity: 0.8;">Golongan Darah Terverifikasi</div>
                        <div class="fs-2 fw-bold dc-tabular">{{ $donor->blood_group_label ?: '--' }}</div>
                        <div class="small dc-tabular" style="opacity: 0.85;">{{ $card->card_number }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5 Milestone Badge Cards -->
        <div class="row g-4">
            @foreach ($evaluation['tier_cards'] as $cardItem)
                @php
                    $meta = $cardItem['meta'];
                    $earned = $cardItem['earned'];
                    $milestone = $cardItem['milestone'];
                @endphp
                <div class="col-md-6 col-xl-4">
                    <div class="dc-card p-4 h-100 d-flex flex-column {{ $earned ? '' : 'dc-milestone-locked' }}">
                        <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                            <span
                                class="dc-milestone-medallion"
                                style="background: {{ $earned ? $meta['accent'] : '#94a3b8' }};"
                            >
                                <i class="bi {{ $meta['icon'] }}"></i>
                            </span>
                            @if ($earned)
                                <span class="dc-pill dc-pill-success">
                                    <i class="bi bi-patch-check-fill"></i> Diraih
                                </span>
                            @else
                                <span class="dc-pill dc-pill-neutral">
                                    <i class="bi bi-lock-fill"></i> Terkunci
                                </span>
                            @endif
                        </div>

                        <div class="dc-eyebrow">{{ $meta['subtitle'] }}</div>
                        <h3 class="dc-title-3 mt-1 mb-1">{{ $meta['title'] }}</h3>
                        <p class="dc-caption mb-3">{{ $meta['description'] }}</p>

                        <div class="mt-auto pt-3 border-top">
                            @if ($earned && $milestone)
                                <div class="dc-caption dc-tabular mb-2">
                                    No. Piagam: <strong class="text-dark">{{ $milestone->certificate_number }}</strong><br>
                                    Dianugerahkan: {{ $milestone->awarded_at->translatedFormat('d M Y') }}
                                </div>
                                <a href="{{ route('loyalty.milestones.certificate', $milestone) }}" class="btn btn-dc-primary btn-sm w-100">
                                    <i class="bi bi-file-earmark-pdf-fill"></i>
                                    Unduh E-Sertifikat PDF
                                </a>
                            @else
                                <div class="d-flex justify-content-between dc-caption dc-tabular mb-1">
                                    <span>Progres Menuju Lencana</span>
                                    <strong>{{ number_format($cardItem['progress_pct'], 0) }}%</strong>
                                </div>
                                <div class="progress mb-2" style="height: 7px;">
                                    <div class="progress-bar bg-danger" role="progressbar" style="width: {{ min(100, $cardItem['progress_pct']) }}%"></div>
                                </div>
                                <div class="dc-caption">
                                    Butuh <strong class="dc-tabular text-dark">{{ $cardItem['remaining'] }}</strong> donasi terverifikasi lagi.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endsection

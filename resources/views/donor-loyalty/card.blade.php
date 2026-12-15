@extends('layouts.app')

@section('title', 'E-Donor Card ' . $card->card_number)

@push('styles')
<style>
    .dc-edonor-card {
        max-width: 36rem;
        margin: 0 auto;
        border-radius: 1.75rem;
        overflow: hidden;
        background: #ffffff;
        border: 1px solid rgba(15, 23, 42, 0.1);
        box-shadow: 0 26px 60px -16px rgba(15, 23, 42, 0.2), 0 8px 24px -6px rgba(220, 38, 38, 0.12);
    }
    .dc-edonor-face {
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 48%, #991b1b 100%);
        color: #ffffff;
        padding: 1.75rem 1.85rem;
        position: relative;
    }
    .dc-edonor-qr-stage {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 1rem;
        border-radius: 1.25rem;
        background: #ffffff;
        border: 1.5px solid rgba(15, 23, 42, 0.1);
        box-shadow: 0 8px 22px -6px rgba(15, 23, 42, 0.09);
    }
    .dc-edonor-qr-stage svg {
        display: block;
        width: 14rem;
        height: 14rem;
    }
    @media print {
        .dc-navbar,
        footer,
        .dc-no-print {
            display: none !important;
        }
        body {
            background: #ffffff !important;
        }
        .dc-edonor-card {
            box-shadow: none !important;
            border: 1.5px solid #0f172a !important;
        }
    }
</style>
@endpush

@section('content')
<section class="py-4 py-lg-5">
    <div class="container" style="max-width: 60rem;">
        <!-- Header & Loyalty Module Navigation -->
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 dc-no-print">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb mb-0 dc-caption">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                        <li class="breadcrumb-item active" aria-current="page">E-Donor Card Digital</li>
                    </ol>
                </nav>
                <div class="dc-eyebrow">Identitas Pendonor Sukarela Terverifikasi</div>
                <h1 class="dc-title-1 mt-1 mb-0">Kartu Identitas Pendonor (E-Donor Card)</h1>
            </div>

            <div class="d-flex flex-wrap gap-2">
                @if (Route::has('loyalty.history'))
                    <a href="{{ route('loyalty.history') }}" class="btn btn-dc-secondary btn-sm">
                        <i class="bi bi-journal-medical"></i>
                        Buku Log Donasi
                    </a>
                @endif
                @if (Route::has('loyalty.milestones'))
                    <a href="{{ route('loyalty.milestones') }}" class="btn btn-dc-secondary btn-sm">
                        <i class="bi bi-award-fill text-danger"></i>
                        Milestone &amp; E-Sertifikat
                    </a>
                @endif
                <button type="button" onclick="window.print()" class="btn btn-dc-primary btn-sm">
                    <i class="bi bi-printer"></i>
                    Cetak / Simpan PDF
                </button>
            </div>
        </div>

        <!-- Apple Wallet Metallic E-Donor Card -->
        <article class="dc-edonor-card" aria-label="Kartu Donor Digital DarahConnect">
            <div class="dc-edonor-face">
                <div class="d-flex align-items-start justify-content-between gap-3 mb-4">
                    <div>
                        <div class="text-uppercase fw-bold" style="font-size: 0.7rem; letter-spacing: 0.11em; opacity: 0.85;">
                            DarahConnect &middot; E-Donor Identity Pass
                        </div>
                        <div class="fw-bold fs-4 mt-1">{{ $donor->name }}</div>
                        <div class="small" style="opacity: 0.85;">
                            {{ $donor->region?->name ?? 'Indonesia' }}
                            @if ($donor->gender)
                                &middot; {{ $donor->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}
                            @endif
                        </div>
                    </div>

                    <div class="rounded-4 bg-white text-danger fw-bold dc-tabular d-inline-flex align-items-center justify-content-center px-3 py-2 shadow-sm" style="font-size: 1.35rem; min-width: 3.6rem;">
                        {{ $donor->blood_group_label ?: '--' }}
                    </div>
                </div>

                <div class="row g-3 pt-3 border-top border-white border-opacity-25 small dc-tabular">
                    <div class="col-6">
                        <div style="opacity: 0.75; font-size: 0.72rem; text-transform: uppercase;">No. Induk E-Donor</div>
                        <div class="fw-bold fs-6">{{ $card->card_number }}</div>
                    </div>
                    <div class="col-6 text-end">
                        <div style="opacity: 0.75; font-size: 0.72rem; text-transform: uppercase;">Total Donasi Terverifikasi</div>
                        <div class="fw-bold fs-6">{{ $verifiedDonationsCount }} Kali Donasi</div>
                    </div>
                </div>
            </div>

            <!-- Readiness & Security Strip -->
            <div class="px-4 py-3 bg-light border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                <span class="dc-pill {{ $readiness['ready'] ? 'dc-pill-success' : 'dc-pill-warning' }}">
                    <i class="bi {{ $readiness['ready'] ? 'bi-heart-pulse-fill' : 'bi-clock-history' }}"></i>
                    {{ $readiness['label'] }}
                </span>

                <span class="dc-caption dc-tabular">
                    <i class="bi bi-shield-lock-fill text-success me-1"></i>
                    AES-256 Encrypted &middot; Sig <strong>#{{ $card->short_signature }}</strong>
                </span>
            </div>

            <!-- Encrypted QR Code Stage -->
            <div class="p-4 p-md-5 text-center">
                <div class="dc-eyebrow mb-2">Pindai Instan di Loket Registrasi UDD</div>

                <div class="dc-edonor-qr-stage mb-3" role="img" aria-label="QR Code Terenkripsi E-Donor Card {{ $card->card_number }}">
                    {!! $qrSvg !!}
                </div>

                <div class="dc-caption dc-tabular mb-3">
                    Diterbitkan {{ $card->issued_at->translatedFormat('d M Y') }}
                    @if ($card->token_rotated_at)
                        &middot; Token diperbarui {{ $card->token_rotated_at->translatedFormat('d M Y, H:i') }} WIB
                    @endif
                    @if ($card->last_scanned_at)
                        &middot; Terakhir dipindai {{ $card->last_scanned_at->diffForHumans() }}
                    @endif
                </div>

                <div class="p-3 rounded-4 bg-light border text-start dc-caption">
                    <i class="bi bi-lightning-charge-fill text-danger me-1"></i>
                    Tunjukkan QR Code terenkripsi ini kepada petugas loket UDD PMI untuk <em>fast-track check-in</em> otomatis tanpa perlu membawa kartu donor fisik.
                </div>
            </div>
        </article>

        <!-- Token Security Rotation Controls -->
        <div class="dc-card p-4 mt-4 dc-no-print" style="max-width: 36rem; margin-left: auto; margin-right: auto;">
            <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
                <div>
                    <div class="fw-semibold small text-dark">
                        <i class="bi bi-key-fill text-danger me-1"></i>Keamanan Token QR Code
                    </div>
                    <div class="dc-caption">
                        Perbarui kunci enkripsi QR kapan saja apabila tangkapan layar kartu Anda pernah dibagikan atau perangkat berpindah tangan.
                    </div>
                </div>

                <form action="{{ route('loyalty.card.rotate') }}" method="POST" class="flex-shrink-0">
                    @csrf
                    <button type="submit" class="btn btn-dc-secondary btn-sm">
                        <i class="bi bi-arrow-repeat"></i>
                        Rotasi Token QR
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection

@extends('layouts.app')

@section('title', 'Rekam Flebotomi ' . $donation->bag_barcode)

@push('styles')
<style>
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
<section class="py-4 py-lg-5">
    <div class="container" style="max-width: 64rem;">
        <!-- Header & Actions -->
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 dc-no-print">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb mb-0 dc-caption">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('clinical.donations.index') }}" class="text-decoration-none text-secondary">Flebotomi &amp; Barcode</a></li>
                        <li class="breadcrumb-item active dc-tabular" aria-current="page">{{ $donation->bag_barcode }}</li>
                    </ol>
                </nav>
                <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                    <span class="dc-pill {{ $donation->status->pillClass() }}">
                        <i class="bi {{ $donation->status->icon() }}"></i>
                        {{ $donation->status->label() }}
                    </span>
                    <span class="dc-caption dc-tabular">Kode Donasi: <strong>{{ $donation->donation_code }}</strong></span>
                </div>
                <h1 class="dc-title-1 mt-1 mb-0">Rekam Flebotomi &amp; Label Kantong</h1>
            </div>

            <div class="d-flex flex-wrap gap-2">
                @if (Route::has('clinical.screenings.create') && ! $donation->hasImltdScreening())
                    <a href="{{ route('clinical.screenings.create', ['donation_id' => $donation->id]) }}" class="btn btn-dc-primary">
                        <i class="bi bi-virus2"></i>
                        Input Uji Lab IMLTD
                    </a>
                @endif
                <button type="button" onclick="window.print()" class="btn btn-dc-secondary">
                    <i class="bi bi-printer"></i>
                    Cetak Label Barcode
                </button>
                <a href="{{ route('clinical.donations.index') }}" class="btn btn-dc-secondary">
                    <i class="bi bi-arrow-left"></i>
                    Daftar Flebotomi
                </a>
            </div>
        </div>

        <div class="row g-4 align-items-start">
            <!-- Left: Printable Blood Bag Barcode Label & Collection Details -->
            <div class="col-lg-8">
                <!-- Physical Bag Barcode Sticker Card -->
                <div class="dc-card p-4 p-md-5 mb-4 border-2">
                    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 pb-3 mb-3 border-bottom">
                        <div class="d-flex align-items-center gap-3">
                            <span class="dc-blood-badge" style="width: 3.6rem; height: 3.6rem; font-size: 1.35rem;">
                                {{ $donation->blood_group_label ?: '--' }}
                            </span>
                            <div>
                                <div class="dc-eyebrow">Label Fisik Kantong Darah</div>
                                <h2 class="dc-title-2 dc-tabular mb-0 mt-1">{{ $donation->bag_barcode }}</h2>
                                <div class="dc-caption">
                                    {{ $donation->component_type->label() }} &middot; <strong class="text-dark">{{ $donation->volume_ml }} ml</strong>
                                </div>
                            </div>
                        </div>

                        <div class="text-sm-end">
                            <div class="dc-caption">Waktu Pengambilan</div>
                            <div class="fw-bold dc-tabular text-dark">{{ $donation->collected_at->translatedFormat('d M Y') }}</div>
                            <div class="dc-caption dc-tabular">{{ $donation->collected_at->format('H:i') }} WIB</div>
                        </div>
                    </div>

                    <div class="p-3 rounded-4 bg-white border text-center mb-4">
                        {!! $barcodeSvg !!}
                    </div>

                    <div class="row g-3 small">
                        <div class="col-sm-6">
                            <div class="p-3 rounded-4 bg-light h-100">
                                <div class="dc-caption">Identitas Pendonor</div>
                                <div class="fw-bold text-dark mt-1">{{ $donation->donor?->name }}</div>
                                <div class="dc-caption">{{ $donation->donor?->email }}</div>
                                @if ($donation->donor?->last_donated_at)
                                    <div class="dc-caption mt-1 text-success">
                                        <i class="bi bi-check-circle-fill me-1"></i>Tersinkron donor terakhir: {{ $donation->donor->last_donated_at->translatedFormat('d M Y') }}
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="col-sm-6">
                            <div class="p-3 rounded-4 bg-light h-100">
                                <div class="dc-caption">Spesifikasi Kantong &amp; Sadap</div>
                                <div class="fw-bold text-dark mt-1">{{ $donation->bag_type_label }}</div>
                                <div class="dc-caption dc-tabular">
                                    {{ $donation->venipuncture_arm_label }} &middot; Durasi {{ $donation->duration_minutes }} menit
                                </div>
                                <div class="dc-caption mt-1">
                                    Reaksi: <strong class="text-dark">{{ $donation->donor_reaction_label }}</strong>
                                </div>
                            </div>
                        </div>
                    </div>

                    @if ($donation->reaction_notes)
                        <div class="p-3 rounded-4 bg-light border mt-3">
                            <div class="dc-caption fw-semibold text-dark mb-1">Catatan Observasi Flebotomis:</div>
                            <div class="small text-secondary">{{ $donation->reaction_notes }}</div>
                        </div>
                    @endif
                </div>

                <!-- Linked Pre-Donor Physical Examination Summary -->
                @if ($donation->physicalExamination)
                    <div class="dc-card p-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div>
                                <div class="dc-eyebrow">Rekam Pemeriksaan Fisik Terkait</div>
                                <h3 class="dc-title-3 mb-0 mt-1 dc-tabular">{{ $donation->physicalExamination->exam_code }}</h3>
                            </div>
                            <a href="{{ route('clinical.examinations.show', $donation->physicalExamination) }}" class="btn btn-dc-soft btn-sm dc-no-print">
                                Lihat Pemeriksaan <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>

                        <div class="row g-2 small dc-tabular">
                            <div class="col-6 col-md-3">
                                <div class="p-2 rounded-3 bg-light">
                                    <div class="dc-caption">Tekanan Darah</div>
                                    <div class="fw-bold text-dark">{{ $donation->physicalExamination->blood_pressure_label }}</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="p-2 rounded-3 bg-light">
                                    <div class="dc-caption">Hemoglobin</div>
                                    <div class="fw-bold text-dark">{{ number_format($donation->physicalExamination->hemoglobin_level, 1) }} g/dL</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="p-2 rounded-3 bg-light">
                                    <div class="dc-caption">Berat Badan</div>
                                    <div class="fw-bold text-dark">{{ number_format($donation->physicalExamination->weight_kg, 1) }} kg</div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="p-2 rounded-3 bg-light">
                                    <div class="dc-caption">Suhu &amp; Nadi</div>
                                    <div class="fw-bold text-dark">{{ number_format($donation->physicalExamination->body_temperature_c, 1) }} °C / {{ $donation->physicalExamination->pulse_bpm }} bpm</div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Right: Audit Trail & Lab Next Step -->
            <div class="col-lg-4">
                <div class="dc-card p-4 mb-4">
                    <div class="dc-eyebrow mb-3">Metadata Layanan UDD</div>
                    <div class="vstack gap-3 small">
                        <div>
                            <div class="dc-caption">Fasilitas UDD</div>
                            <div class="fw-semibold text-dark">{{ $donation->facility?->name }}</div>
                        </div>
                        <div>
                            <div class="dc-caption">Petugas Flebotomis</div>
                            <div class="fw-semibold text-dark">{{ $donation->phlebotomist?->name }}</div>
                        </div>
                        <div>
                            <div class="dc-caption">Status Pengujian Lab IMLTD</div>
                            <div class="mt-1">
                                <span class="dc-pill {{ $donation->status->pillClass() }}">
                                    <i class="bi {{ $donation->status->icon() }}"></i>
                                    {{ $donation->status->label() }}
                                </span>
                            </div>
                        </div>

                        @if ($donation->physicalExamination?->booking)
                            <div class="pt-2 border-top">
                                <div class="dc-caption">Tiket Booking Sesi Terkait</div>
                                <div class="fw-semibold dc-tabular text-dark">{{ $donation->physicalExamination->booking->booking_code }}</div>
                                <span class="dc-pill {{ $donation->physicalExamination->booking->status->pillClass() }} mt-1">
                                    {{ $donation->physicalExamination->booking->status->label() }}
                                </span>
                            </div>
                        @endif

                        @if ($donation->physicalExamination?->commitment)
                            <div class="pt-2 border-top">
                                <div class="dc-caption">Komitmen Donor Darurat</div>
                                <div class="fw-semibold dc-tabular text-dark">{{ $donation->physicalExamination->commitment->pledge_code }}</div>
                                <span class="dc-pill {{ $donation->physicalExamination->commitment->status->pillClass() }} mt-1">
                                    {{ $donation->physicalExamination->commitment->status->label() }}
                                </span>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="dc-card p-4 bg-light border-0 dc-no-print">
                    <div class="dc-eyebrow mb-2">Tahap Klinis Berikutnya</div>
                    <p class="small text-secondary mb-0">
                        Sampel tabung pendamping kantong <strong class="dc-tabular text-dark">{{ $donation->bag_barcode }}</strong> wajib melalui uji saring 4 parameter infeksi menular (HIV, HBsAg, Anti-HCV, Sifilis) sebelum kantong boleh masuk ke kulkas stok distribusi.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

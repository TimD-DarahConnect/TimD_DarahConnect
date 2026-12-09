@extends('layouts.app')

@section('title', 'Hasil Pemeriksaan Fisik ' . $examination->exam_code)

@section('content')
<section class="py-4 py-lg-5">
    <div class="container" style="max-width: 64rem;">
        <!-- Header & Actions -->
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb mb-0 dc-caption">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('clinical.examinations.index') }}" class="text-decoration-none text-secondary">Pemeriksaan Fisik</a></li>
                        <li class="breadcrumb-item active dc-tabular" aria-current="page">{{ $examination->exam_code }}</li>
                    </ol>
                </nav>
                <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                    <span class="dc-pill {{ $examination->eligibility_status->pillClass() }}">
                        <i class="bi {{ $examination->eligibility_status->icon() }}"></i>
                        {{ $examination->eligibility_status->label() }}
                    </span>
                    <span class="dc-caption dc-tabular">Kode: <strong>{{ $examination->exam_code }}</strong></span>
                </div>
                <h1 class="dc-title-1 mt-1 mb-0">Rekam Pemeriksaan Fisik Pra-Donor</h1>
            </div>

            <div class="d-flex flex-wrap gap-2">
                @if ($examination->isEligible() && Route::has('clinical.donations.create') && ! $examination->hasPhlebotomyRecord())
                    <a href="{{ route('clinical.donations.create', ['examination_id' => $examination->id]) }}" class="btn btn-dc-primary">
                        <i class="bi bi-droplet-half"></i>
                        Lanjut Catat Flebotomi
                    </a>
                @endif
                <a href="{{ route('clinical.examinations.index') }}" class="btn btn-dc-secondary">
                    <i class="bi bi-arrow-left"></i>
                    Kembali ke Antrean
                </a>
            </div>
        </div>

        @if (! $examination->isEligible() && ! empty($examination->deferral_reasons))
            <div class="dc-card p-4 mb-4 border-warning border-opacity-50 bg-warning-subtle bg-opacity-25">
                <div class="d-flex align-items-start gap-3">
                    <i class="bi bi-exclamation-triangle-fill text-warning fs-4"></i>
                    <div>
                        <div class="dc-eyebrow text-warning-emphasis">Alasan Penundaan Klinis</div>
                        <ul class="mb-2 ps-3 small text-dark mt-1">
                            @foreach ($examination->deferral_reasons as $reason)
                                <li>{{ $reason }}</li>
                            @endforeach
                        </ul>
                        @if ($examination->deferred_until)
                            <div class="dc-caption dc-tabular">
                                Rekomendasi pemeriksaan ulang paling cepat: <strong class="text-dark">{{ $examination->deferred_until->translatedFormat('d M Y') }}</strong>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        <div class="row g-4 align-items-start">
            <!-- Left: Donor Profile & Per-Parameter Clinical Evaluation -->
            <div class="col-lg-8">
                <div class="dc-card p-4 p-md-5 mb-4">
                    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 pb-4 mb-4 border-bottom">
                        <div class="d-flex align-items-center gap-3">
                            <span class="dc-blood-badge" style="width: 3.4rem; height: 3.4rem; font-size: 1.2rem;">
                                {{ $examination->donor?->blood_group_label ?: '--' }}
                            </span>
                            <div>
                                <div class="dc-eyebrow">Identitas Pendonor</div>
                                <h2 class="dc-title-2 mb-0 mt-1">{{ $examination->donor?->name }}</h2>
                                <div class="dc-caption">
                                    {{ $examination->donor?->email }}
                                    @if ($examination->donor?->region)
                                        &middot; {{ $examination->donor->region->name }}
                                    @endif
                                </div>
                            </div>
                        </div>

                        @if ($examination->recommended_bag_volume_ml)
                            <div class="text-sm-end">
                                <div class="dc-caption">Rekomendasi Kantong</div>
                                <div class="dc-title-2 text-success dc-tabular mb-0">{{ $examination->recommended_bag_volume_ml }} ml</div>
                            </div>
                        @endif
                    </div>

                    <div class="dc-eyebrow mb-3">Matriks Evaluasi Parameter Vital</div>
                    <div class="vstack gap-2">
                        @foreach ($vitalChecks as $check)
                            <div class="p-3 rounded-4 border d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 {{ $check['passed'] ? 'bg-white' : 'bg-danger-subtle bg-opacity-25 border-danger-subtle' }}">
                                <div>
                                    <div class="fw-semibold small text-dark">
                                        <i class="bi {{ $check['passed'] ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger' }} me-1"></i>
                                        {{ $check['label'] }}
                                    </div>
                                    <div class="dc-caption">{{ $check['note'] }} (Standar: {{ $check['range'] }})</div>
                                </div>
                                <div class="fw-bold dc-tabular small {{ $check['passed'] ? 'text-dark' : 'text-danger' }}">
                                    {{ $check['value'] }}
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if ($examination->clinical_notes)
                        <div class="p-3 rounded-4 bg-light border mt-4">
                            <div class="dc-caption fw-semibold text-dark mb-1">Catatan Klinis Petugas Pemeriksa:</div>
                            <div class="small text-secondary">{{ $examination->clinical_notes }}</div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Right: Audit Metadata & Next Step -->
            <div class="col-lg-4">
                <div class="dc-card p-4 mb-4">
                    <div class="dc-eyebrow mb-3">Metadata Layanan UDD</div>
                    <div class="vstack gap-3 small">
                        <div>
                            <div class="dc-caption">Fasilitas Pemeriksaan</div>
                            <div class="fw-semibold text-dark">{{ $examination->facility?->name }}</div>
                        </div>
                        <div>
                            <div class="dc-caption">Petugas Kesehatan Pemeriksa</div>
                            <div class="fw-semibold text-dark">{{ $examination->examiner?->name }}</div>
                        </div>
                        <div>
                            <div class="dc-caption">Waktu Pemeriksaan</div>
                            <div class="fw-semibold text-dark dc-tabular">{{ $examination->examined_at->translatedFormat('d M Y, H:i') }} WIB</div>
                        </div>
                        <div>
                            <div class="dc-caption">Jalur Kedatangan</div>
                            <div class="fw-semibold text-dark">{{ $examination->checkin_channel_label }}</div>
                        </div>
                        @if ($examination->booking)
                            <div>
                                <div class="dc-caption">Tiket Reservasi Terkait</div>
                                <div class="fw-semibold text-dark dc-tabular">{{ $examination->booking->booking_code }}</div>
                                <div class="dc-caption">{{ $examination->booking->session?->session_label }}</div>
                            </div>
                        @endif
                        @if ($examination->commitment)
                            <div>
                                <div class="dc-caption">Komitmen Donor Darurat</div>
                                <div class="fw-semibold text-dark dc-tabular">{{ $examination->commitment->pledge_code }}</div>
                                <div class="dc-caption">Kasus {{ $examination->commitment->bloodRequest?->request_code }}</div>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="dc-card p-4">
                    <div class="dc-eyebrow mb-2">Tahap Selanjutnya</div>
                    @if ($examination->isEligible())
                        <p class="dc-caption mb-3">
                            Pendonor dinyatakan <strong>lolos seleksi fisik pra-donor</strong>. Silakan arahkan pendonor ke kursi penyadapan untuk pencatatan flebotomi dan barcode kantong darah.
                        </p>
                        @if (Route::has('clinical.donations.create') && ! $examination->hasPhlebotomyRecord())
                            <a href="{{ route('clinical.donations.create', ['examination_id' => $examination->id]) }}" class="btn btn-dc-primary w-100">
                                <i class="bi bi-droplet-half"></i>
                                Lanjut ke Flebotomi
                            </a>
                        @else
                            <span class="dc-pill dc-pill-success w-100 justify-content-center py-2">
                                <i class="bi bi-check2-circle"></i> Siap di Antrean Flebotomi
                            </span>
                        @endif
                    @else
                        <p class="dc-caption mb-0">
                            Pendonor belum dapat melanjutkan ke tahap flebotomi demi keselamatan medis. Berikan edukasi ramah mengenai hasil vital dan jadwal pemeriksaan ulang.
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

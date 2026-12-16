@extends('layouts.app')

@section('title', 'Laporan Uji Lab IMLTD ' . $screening->lab_ref_code)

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
                        <li class="breadcrumb-item"><a href="{{ route('clinical.screenings.index') }}" class="text-decoration-none text-secondary">Lab IMLTD</a></li>
                        <li class="breadcrumb-item active dc-tabular" aria-current="page">{{ $screening->lab_ref_code }}</li>
                    </ol>
                </nav>
                <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                    <span class="dc-pill {{ $screening->outcome->pillClass() }}">
                        <i class="bi {{ $screening->outcome->icon() }}"></i>
                        {{ $screening->outcome->label() }}
                    </span>
                    <span class="dc-caption dc-tabular">Ref. Lab: <strong>{{ $screening->lab_ref_code }}</strong></span>
                </div>
                <h1 class="dc-title-1 mt-1 mb-0">Laporan Hasil Uji Saring Lab IMLTD</h1>
            </div>

            <div class="d-flex flex-wrap gap-2">
                @if ($screening->isCleared() && Route::has('inventory.units.create'))
                    <a href="{{ route('inventory.units.create') }}" class="btn btn-dc-primary">
                        <i class="bi bi-box-seam-fill"></i>
                        Serap ke Inventori Kulkas
                    </a>
                @endif
                <button type="button" onclick="window.print()" class="btn btn-dc-secondary">
                    <i class="bi bi-printer"></i>
                    Cetak Laporan Lab
                </button>
                <a href="{{ route('clinical.screenings.index') }}" class="btn btn-dc-secondary">
                    <i class="bi bi-arrow-left"></i>
                    Daftar Lab IMLTD
                </a>
            </div>
        </div>

        @if (! $screening->isCleared())
            <div class="dc-card p-4 mb-4 border-danger border-opacity-50 bg-danger-subtle bg-opacity-25">
                <div class="d-flex align-items-start gap-3">
                    <i class="bi bi-exclamation-octagon-fill text-danger fs-4"></i>
                    <div>
                        <div class="dc-eyebrow text-danger">Protokol Zero-Tolerance — Kantong Dikunci &amp; Wajib Afkir B3</div>
                        <div class="small fw-semibold text-dark mt-1">
                            Nomor Berita Acara Pemusnahan: <span class="dc-tabular text-danger">{{ $screening->disposal_protocol_code }}</span>
                        </div>
                        @if (! empty($screening->reactive_parameters))
                            <ul class="mb-0 ps-3 small text-dark mt-1">
                                @foreach ($screening->reactive_parameters as $param)
                                    <li>{{ $param }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        <div class="row g-4 align-items-start">
            <div class="col-lg-8">
                <div class="dc-card p-4 p-md-5">
                    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 pb-4 mb-4 border-bottom">
                        <div class="d-flex align-items-center gap-3">
                            <span class="dc-blood-badge" style="width: 3.5rem; height: 3.5rem; font-size: 1.25rem;">
                                {{ $screening->bloodDonation?->blood_group_label ?: '--' }}
                            </span>
                            <div>
                                <div class="dc-eyebrow">Kantong Darah Diuji</div>
                                <div class="dc-title-2 dc-tabular mb-0 mt-1">{{ $screening->bloodDonation?->bag_barcode }}</div>
                                <div class="dc-caption dc-tabular">
                                    {{ $screening->bloodDonation?->component_type?->label() }} &middot;
                                    <strong>{{ $screening->bloodDonation?->volume_ml }} ml</strong> &middot;
                                    {{ $screening->bloodDonation?->donation_code }}
                                </div>
                            </div>
                        </div>

                        <div class="text-sm-end">
                            <div class="dc-caption">Metode Uji</div>
                            <div class="fw-semibold small text-dark">{{ $screening->test_method_label }}</div>
                        </div>
                    </div>

                    <div class="dc-eyebrow mb-3">Hasil Pembacaan 4 Parameter Wajib IMLTD</div>
                    <div class="vstack gap-2">
                        @foreach ($screening->parameter_matrix as $pm)
                            <div class="p-3 rounded-4 border d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 {{ $pm['is_safe'] ? 'bg-white' : 'bg-danger-subtle bg-opacity-25 border-danger-subtle' }}">
                                <div class="fw-semibold small text-dark">
                                    <i class="bi {{ $pm['is_safe'] ? 'bi-check-circle-fill text-success' : 'bi-x-octagon-fill text-danger' }} me-2"></i>
                                    {{ $pm['label'] }}
                                </div>
                                <span class="badge rounded-pill {{ $pm['is_safe'] ? 'bg-success-subtle text-success-emphasis' : 'bg-danger-subtle text-danger-emphasis' }}">
                                    {{ $pm['label_result'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>

                    @if ($screening->lab_notes)
                        <div class="p-3 rounded-4 bg-light border mt-4">
                            <div class="dc-caption fw-semibold text-dark mb-1">Catatan Analis Laboratorium:</div>
                            <div class="small text-secondary">{{ $screening->lab_notes }}</div>
                        </div>
                    @endif
                </div>
            </div>

            <div class="col-lg-4">
                <div class="dc-card p-4">
                    <div class="dc-eyebrow mb-3">Metadata Otorisasi Lab</div>
                    <div class="vstack gap-3 small">
                        <div>
                            <div class="dc-caption">Laboratorium UDD PMI</div>
                            <div class="fw-semibold text-dark">{{ $screening->facility?->name }}</div>
                        </div>
                        <div>
                            <div class="dc-caption">Analis Laboratorium</div>
                            <div class="fw-semibold text-dark">{{ $screening->analyst?->name }}</div>
                        </div>
                        <div>
                            <div class="dc-caption">Waktu Verifikasi Lab</div>
                            <div class="fw-semibold text-dark dc-tabular">{{ $screening->screened_at->translatedFormat('d M Y, H:i') }} WIB</div>
                        </div>
                        <div>
                            <div class="dc-caption">Status Kantong Flebotomi</div>
                            <div class="mt-1">
                                @if ($screening->bloodDonation)
                                    <span class="dc-pill {{ $screening->bloodDonation->status->pillClass() }}">
                                        {{ $screening->bloodDonation->status->label() }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

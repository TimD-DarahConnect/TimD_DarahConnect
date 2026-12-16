@extends('layouts.app')

@section('title', 'Input Hasil Uji Saring Lab IMLTD')

@section('content')
@php
    $activeDonationId = old('blood_donation_id', $selectedDonation?->id);
@endphp

<section class="py-4 py-lg-5">
    <div class="container" style="max-width: 58rem;">
        <!-- Header -->
        <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 mb-4">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb mb-0 dc-caption">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('clinical.screenings.index') }}" class="text-decoration-none text-secondary">Lab IMLTD</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Input Hasil Uji</li>
                    </ol>
                </nav>
                <div class="dc-eyebrow">Uji Saring Infeksi Menular Lewat Transfusi Darah</div>
                <h1 class="dc-title-1 mt-1 mb-0">Input Hasil Uji Lab IMLTD (4 Parameter)</h1>
            </div>

            <a href="{{ route('clinical.screenings.index') }}" class="btn btn-dc-secondary">
                <i class="bi bi-arrow-left"></i>
                Kembali
            </a>
        </div>

        @if ($pendingDonations->isEmpty())
            <div class="dc-card p-4 p-md-5 text-center">
                <i class="bi bi-virus2 text-danger fs-1 d-block mb-2"></i>
                <h2 class="dc-title-2 mb-2">Antrean Uji Lab IMLTD Kosong</h2>
                <p class="text-secondary mb-4">
                    Seluruh kantong hasil penyadapan flebotomi sudah memiliki hasil uji lab IMLTD. Catat penyadapan baru terlebih dahulu jika ada pendonor yang siap sadap.
                </p>
                <a href="{{ route('clinical.donations.index') }}" class="btn btn-dc-primary">
                    <i class="bi bi-droplet-half"></i>
                    Buka Antrean Flebotomi
                </a>
            </div>
        @else
            <form action="{{ route('clinical.screenings.store') }}" method="POST" class="dc-card p-4 p-md-5">
                @csrf

                <!-- 1. Select Pending Phlebotomy Bag -->
                <div class="mb-4 pb-4 border-bottom">
                    <div class="dc-eyebrow mb-2">1. Pilih Kantong Hasil Flebotomi</div>
                    <div class="row g-3">
                        <div class="col-md-7">
                            <label for="blood_donation_id" class="form-label fw-semibold">Barcode Kantong Darah <span class="text-danger">*</span></label>
                            <select
                                name="blood_donation_id"
                                id="blood_donation_id"
                                class="form-select @error('blood_donation_id') is-invalid @enderror"
                                required
                            >
                                <option value="">-- Pilih kantong dari antrean Lab IMLTD --</option>
                                @foreach ($pendingDonations as $bag)
                                    <option value="{{ $bag->id }}" @selected((string) $activeDonationId === (string) $bag->id)>
                                        {{ $bag->bag_barcode }} — {{ $bag->blood_group_label ?: '--' }} {{ $bag->component_type->value }} ({{ $bag->volume_ml }} ml) | Sadap {{ $bag->collected_at->translatedFormat('d M, H:i') }}
                                    </option>
                                @endforeach
                            </select>
                            @error('blood_donation_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-5">
                            <label for="test_method" class="form-label fw-semibold">Metode Pengujian Lab <span class="text-danger">*</span></label>
                            <select name="test_method" id="test_method" class="form-select @error('test_method') is-invalid @enderror" required>
                                @foreach ($methodOptions as $val => $label)
                                    <option value="{{ $val }}" @selected(old('test_method', \App\Models\ImltdScreening::METHOD_CHLIA_ELISA) === $val)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('test_method')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- 2. Mandatory 4-Parameter Screening Matrix -->
                <div class="mb-4 pb-4 border-bottom">
                    <div class="dc-eyebrow mb-1">2. Pembacaan 4 Parameter Wajib IMLTD (Zero-Tolerance)</div>
                    <p class="dc-caption mb-3">
                        Sesuai standar keamanan darah PMI &amp; Kemenkes, <strong>keempat parameter wajib Non-Reaktif</strong> agar kantong lolos masuk kulkas stok. Bila 1 parameter saja Reaktif/Grayzone, kantong otomatis dikunci untuk pemusnahan B3.
                    </p>

                    <div class="row g-3">
                        @foreach ([
                            'hiv_result' => ['label' => 'Anti-HIV 1/2 (HIV)', 'hint' => 'Human Immunodeficiency Virus'],
                            'hbsag_result' => ['label' => 'HBsAg (Hepatitis B)', 'hint' => 'Hepatitis B Surface Antigen'],
                            'hcv_result' => ['label' => 'Anti-HCV (Hepatitis C)', 'hint' => 'Hepatitis C Virus Antibody'],
                            'syphilis_result' => ['label' => 'TPHA / RPR (Sifilis)', 'hint' => 'Treponema pallidum'],
                        ] as $field => $meta)
                            <div class="col-md-6">
                                <label for="{{ $field }}" class="form-label fw-semibold mb-1">{{ $meta['label'] }} <span class="text-danger">*</span></label>
                                <div class="dc-caption mb-1">{{ $meta['hint'] }}</div>
                                <select
                                    name="{{ $field }}"
                                    id="{{ $field }}"
                                    class="form-select imltd-marker-select @error($field) is-invalid @enderror"
                                    required
                                >
                                    @foreach ($resultOptions as $val => $label)
                                        <option value="{{ $val }}" @selected(old($field, \App\Models\ImltdScreening::RESULT_NON_REACTIVE) === $val)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error($field)
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        @endforeach
                    </div>

                    <!-- Real-time Zero-Tolerance Preview Alert -->
                    <div id="verdictPreviewBox" class="p-3 rounded-4 border mt-4 small d-flex align-items-start gap-2 bg-success-subtle border-success-subtle text-success-emphasis">
                        <i class="bi bi-shield-check fs-5" id="verdictPreviewIcon"></i>
                        <div id="verdictPreviewText">
                            <strong>Pratinjau Keputusan: LOLOS AMAN (Non-Reaktif).</strong> Seluruh 4 parameter aman; kantong akan berstatus <em>Lolos Uji IMLTD</em> dan siap diserap ke inventori kulkas stok.
                        </div>
                    </div>
                </div>

                <!-- 3. Disposal Code (Optional) & Analyst Notes -->
                <div class="mb-4">
                    <div class="dc-eyebrow mb-3">3. Nomor Berita Acara Afkir (Khusus Reaktif) &amp; Catatan Analis</div>
                    <div class="row g-3">
                        <div class="col-md-5" id="disposalCodeWrap">
                            <label for="disposal_protocol_code" class="form-label fw-semibold">Kode Berita Acara Pemusnahan B3</label>
                            <input
                                type="text"
                                name="disposal_protocol_code"
                                id="disposal_protocol_code"
                                value="{{ old('disposal_protocol_code') }}"
                                class="form-control dc-tabular text-uppercase @error('disposal_protocol_code') is-invalid @enderror"
                                placeholder="Otomatis jika reaktif (BA-AFKIR-...)"
                            >
                            @error('disposal_protocol_code')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-7">
                            <label for="lab_notes" class="form-label fw-semibold">Catatan Analis Laboratorium</label>
                            <textarea
                                name="lab_notes"
                                id="lab_notes"
                                rows="2"
                                class="form-control @error('lab_notes') is-invalid @enderror"
                                placeholder="Contoh: Nomor lot reagen, nilai S/CO pembacaan alat ChLIA, atau catatan karantina B3."
                            >{{ old('lab_notes') }}</textarea>
                            @error('lab_notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('clinical.screenings.index') }}" class="btn btn-dc-secondary">Batal</a>
                    <button type="submit" class="btn btn-dc-primary">
                        <i class="bi bi-check2-circle"></i>
                        Simpan &amp; Kunci Hasil Lab IMLTD
                    </button>
                </div>
            </form>
        @endif
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const selects = document.querySelectorAll('.imltd-marker-select');
    const previewBox = document.getElementById('verdictPreviewBox');
    const previewIcon = document.getElementById('verdictPreviewIcon');
    const previewText = document.getElementById('verdictPreviewText');

    function evaluatePreview() {
        let reactiveCount = 0;
        selects.forEach(s => {
            if (s.value !== 'non_reactive') reactiveCount++;
        });

        if (!previewBox || !previewIcon || !previewText) return;

        if (reactiveCount === 0) {
            previewBox.className = 'p-3 rounded-4 border mt-4 small d-flex align-items-start gap-2 bg-success-subtle border-success-subtle text-success-emphasis';
            previewIcon.className = 'bi bi-shield-check fs-5';
            previewText.innerHTML = '<strong>Pratinjau Keputusan: LOLOS AMAN (Non-Reaktif).</strong> Seluruh 4 parameter aman; kantong akan berstatus <em>Lolos Uji IMLTD</em> dan siap diserap ke inventori kulkas stok.';
        } else {
            previewBox.className = 'p-3 rounded-4 border mt-4 small d-flex align-items-start gap-2 bg-danger-subtle border-danger-subtle text-danger-emphasis';
            previewIcon.className = 'bi bi-exclamation-octagon-fill fs-5';
            previewText.innerHTML = '<strong>PERINGATAN ZERO-TOLERANCE (' + reactiveCount + ' parameter reaktif/grayzone):</strong> Kantong akan <strong>DIKUNCI PERMANEN</strong> dari distribusi dan diterbitkan Berita Acara Pemusnahan Limbah Medis B3.';
        }
    }

    selects.forEach(s => s.addEventListener('change', evaluatePreview));
    evaluatePreview();
});
</script>
@endpush

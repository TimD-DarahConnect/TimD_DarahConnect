@extends('layouts.app')

@section('title', 'Catat Uji Silang Serasi (Crossmatch)')

@section('content')
<section class="py-4 py-lg-5">
    <div class="container">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb mb-0 dc-caption">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('handovers.crossmatches.index') }}" class="text-decoration-none text-secondary">Uji Crossmatch</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Catat Hasil Uji</li>
                    </ol>
                </nav>
                <div class="dc-eyebrow">Laboratorium Imunohematologi BDRS / UDD</div>
                <h1 class="dc-title-1 mt-1 mb-1">Formulir Uji Silang Serasi (Crossmatch)</h1>
                <p class="dc-caption mb-0">
                    Cocokkan sampel darah pasien dengan kantong donor tersedia. Kantong yang dinyatakan <strong>Kompatibel</strong> akan langsung direservasi otomatis untuk penerbitan BAST.
                </p>
            </div>

            <a href="{{ route('handovers.crossmatches.index') }}" class="btn btn-dc-secondary">
                <i class="bi bi-arrow-left"></i>
                Kembali ke Daftar
            </a>
        </div>

        @if ($errors->any())
            <div class="dc-card p-3 mb-4 border-danger-subtle bg-danger-subtle text-danger-emphasis" role="alert">
                <div class="fw-semibold small mb-1">
                    <i class="bi bi-exclamation-circle-fill me-1"></i>Periksa kembali isian uji silang serasi:
                </div>
                <ul class="mb-0 ps-3 small">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('handovers.crossmatches.store') }}" method="POST" id="crossmatchForm" novalidate>
            @csrf

            <div class="row g-4 g-xl-5 align-items-start">
                <div class="col-lg-8">
                    <!-- Section 1: Pasangan Pasien & Kantong Donor -->
                    <div class="dc-card p-4 p-md-5 mb-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div>
                                <div class="dc-eyebrow">Bagian 01</div>
                                <h2 class="dc-title-2 mb-0 mt-1">Pasien &amp; Kantong Donor Kandidat</h2>
                            </div>
                            <i class="bi bi-people-fill text-danger fs-3"></i>
                        </div>

                        <div class="row g-3">
                            <div class="col-12">
                                <label for="blood_request_id" class="form-label">Permohonan Darah Pasien (Aktif) <span class="text-danger">*</span></label>
                                <select id="blood_request_id" name="blood_request_id" class="form-select @error('blood_request_id') is-invalid @enderror" required>
                                    <option value="">Pilih permohonan pasien...</option>
                                    @foreach ($activeRequests as $req)
                                        <option
                                            value="{{ $req->id }}"
                                            data-blood="{{ $req->blood_group_label }}"
                                            data-comp="{{ $req->component_type->value }}"
                                            data-patient="{{ $req->patient_name }}"
                                            @selected((int) old('blood_request_id', $selectedRequestId) === $req->id)
                                        >
                                            {{ $req->request_code }} — {{ $req->patient_name }} ({{ $req->blood_group_label }} {{ $req->component_type->value }}, Sisa {{ $req->remaining_bags }} kantong) — {{ $req->facility?->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('blood_request_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12">
                                <label for="blood_unit_id" class="form-label">Kantong Darah Donor (Urutan FEFO Tersedia) <span class="text-danger">*</span></label>
                                <select id="blood_unit_id" name="blood_unit_id" class="form-select @error('blood_unit_id') is-invalid @enderror" required>
                                    <option value="">Pilih kantong darah dari inventori tersedia...</option>
                                    @foreach ($availableUnits as $unit)
                                        <option
                                            value="{{ $unit->id }}"
                                            data-blood="{{ $unit->blood_group_label }}"
                                            data-comp="{{ $unit->component_type->value }}"
                                            data-barcode="{{ $unit->bag_barcode }}"
                                            @selected((int) old('blood_unit_id') === $unit->id)
                                        >
                                            {{ $unit->bag_barcode }} — {{ $unit->blood_group_label }} {{ $unit->component_type->value }} ({{ $unit->volume_ml }} ml · Exp. {{ $unit->expires_at->translatedFormat('d M Y') }}) — {{ $unit->storage_unit_code }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('blood_unit_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="patient_sample_code" class="form-label">Nomor Tabung Sampel Pasien (EDTA) <span class="text-danger">*</span></label>
                                <input
                                    type="text"
                                    id="patient_sample_code"
                                    name="patient_sample_code"
                                    value="{{ old('patient_sample_code', 'EDTA-'.now()->format('ymd').'-01') }}"
                                    class="form-control dc-tabular text-uppercase @error('patient_sample_code') is-invalid @enderror"
                                    placeholder="EDTA-RSHS-261205-01"
                                    required
                                >
                                @error('patient_sample_code')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="test_method" class="form-label">Metode Pengujian Lab <span class="text-danger">*</span></label>
                                <select id="test_method" name="test_method" class="form-select" required>
                                    <option value="gel_card" @selected(old('test_method', 'gel_card') === 'gel_card')>Metode Gel Card Coombs (LISS/AHG)</option>
                                    <option value="tube_ahg" @selected(old('test_method') === 'tube_ahg')>Metode Tabung 3 Fase (Saline/Bovine/AHG)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Pembacaan Reaksi Serologis -->
                    <div class="dc-card p-4 p-md-5">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div>
                                <div class="dc-eyebrow">Bagian 02</div>
                                <h2 class="dc-title-2 mb-0 mt-1">Pembacaan Fase Uji Silang Serasi</h2>
                            </div>
                            <i class="bi bi-eyedropper text-danger fs-3"></i>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="major_phase" class="form-label">Fase Mayor (Serum Pasien + Sel Donor) <span class="text-danger">*</span></label>
                                <select id="major_phase" name="major_phase" class="form-select" required>
                                    @foreach ($agglutinationOptions as $val => $label)
                                        <option value="{{ $val }}" @selected(old('major_phase', 'negative') === $val)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="minor_phase" class="form-label">Fase Minor (Sel Pasien + Plasma Donor) <span class="text-danger">*</span></label>
                                <select id="minor_phase" name="minor_phase" class="form-select" required>
                                    @foreach ($agglutinationOptions as $val => $label)
                                        <option value="{{ $val }}" @selected(old('minor_phase', 'negative') === $val)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="auto_control" class="form-label">Auto-Control (Serum + Sel Pasien) <span class="text-danger">*</span></label>
                                <select id="auto_control" name="auto_control" class="form-select" required>
                                    <option value="negative" @selected(old('auto_control', 'negative') === 'negative')>Negatif (Normal)</option>
                                    <option value="positive" @selected(old('auto_control') === 'positive')>Positif (Terdeteksi Autoantibodi)</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="direct_coombs" class="form-label">Direct Antiglobulin Test (DCT) <span class="text-danger">*</span></label>
                                <select id="direct_coombs" name="direct_coombs" class="form-select" required>
                                    <option value="negative" @selected(old('direct_coombs', 'negative') === 'negative')>Negatif (Normal)</option>
                                    <option value="positive" @selected(old('direct_coombs') === 'positive')>Positif (Perlu Evaluasi Klinis)</option>
                                </select>
                            </div>

                            <div class="col-12">
                                <label for="lab_notes" class="form-label">Catatan Analis Laboratorium <span class="text-muted fw-normal">(Opsional)</span></label>
                                <textarea
                                    id="lab_notes"
                                    name="lab_notes"
                                    rows="3"
                                    class="form-control"
                                    placeholder="Catatan reaksi inkubasi 37 °C, nomor lot reagen AHG, atau instruksi khusus DPJP..."
                                >{{ old('lab_notes') }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Sticky Live Serology & Safety Verdict -->
                <div class="col-lg-4">
                    <div class="dc-card p-4 position-sticky" style="top: 5.5rem;">
                        <div class="dc-eyebrow mb-2">Keputusan Keselamatan Transfusi</div>
                        <div class="mb-3" id="liveVerdictBadge">
                            <span class="dc-pill dc-pill-success">
                                <i class="bi bi-check-circle-fill"></i> Kompatibel (Aman Transfusi)
                            </span>
                        </div>

                        <div class="vstack gap-2 small mb-4 dc-tabular">
                            <div class="d-flex justify-content-between">
                                <span class="text-secondary">Golongan Pasien</span>
                                <strong class="text-dark" id="pvPatientBlood">--</strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-secondary">Kantong Donor</span>
                                <strong class="text-dark" id="pvUnitBlood">--</strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-secondary">Fase Mayor</span>
                                <strong class="text-success" id="pvMajor">NEGATIVE</strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-secondary">Fase Minor</span>
                                <strong class="text-success" id="pvMinor">NEGATIVE</strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-secondary">Auto / DCT</span>
                                <strong class="text-success" id="pvAutoDct">NEGATIVE / NEGATIVE</strong>
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-dc-primary btn-lg">
                                <i class="bi bi-shield-check"></i>
                                Simpan Hasil Crossmatch
                            </button>
                            <a href="{{ route('handovers.crossmatches.index') }}" class="btn btn-dc-secondary">Batal</a>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const reqEl = document.getElementById('blood_request_id');
    const unitEl = document.getElementById('blood_unit_id');
    const majorEl = document.getElementById('major_phase');
    const minorEl = document.getElementById('minor_phase');
    const autoEl = document.getElementById('auto_control');
    const dctEl = document.getElementById('direct_coombs');

    const pvPatientBlood = document.getElementById('pvPatientBlood');
    const pvUnitBlood = document.getElementById('pvUnitBlood');
    const pvMajor = document.getElementById('pvMajor');
    const pvMinor = document.getElementById('pvMinor');
    const pvAutoDct = document.getElementById('pvAutoDct');
    const badgeEl = document.getElementById('liveVerdictBadge');

    const updatePreview = () => {
        const reqOpt = reqEl?.options[reqEl.selectedIndex];
        const unitOpt = unitEl?.options[unitEl.selectedIndex];

        const pBlood = reqOpt?.dataset?.blood ? `${reqOpt.dataset.blood} ${reqOpt.dataset.comp}` : '--';
        const uBlood = unitOpt?.dataset?.blood ? `${unitOpt.dataset.blood} ${unitOpt.dataset.comp}` : '--';

        if (pvPatientBlood) pvPatientBlood.textContent = pBlood;
        if (pvUnitBlood) pvUnitBlood.textContent = uBlood;

        const major = majorEl?.value || 'negative';
        const minor = minorEl?.value || 'negative';
        const auto = autoEl?.value || 'negative';
        const dct = dctEl?.value || 'negative';

        if (pvMajor) {
            pvMajor.textContent = major.toUpperCase();
            pvMajor.className = major === 'negative' ? 'text-success' : 'text-danger';
        }
        if (pvMinor) {
            pvMinor.textContent = minor.toUpperCase();
            pvMinor.className = minor === 'negative' ? 'text-success' : 'text-warning-emphasis';
        }
        if (pvAutoDct) {
            pvAutoDct.textContent = `${auto.toUpperCase()} / ${dct.toUpperCase()}`;
            pvAutoDct.className = (auto === 'negative' && dct === 'negative') ? 'text-success' : 'text-danger';
        }

        const compMismatch = reqOpt?.dataset?.comp && unitOpt?.dataset?.comp && reqOpt.dataset.comp !== unitOpt.dataset.comp;
        if (badgeEl) {
            if (compMismatch || major !== 'negative' || auto !== 'negative') {
                badgeEl.innerHTML = '<span class="dc-pill dc-pill-critical"><i class="bi bi-x-octagon-fill"></i> Inkompatibel (Ditolak Medis)</span>';
            } else if (minor !== 'negative' || dct !== 'negative') {
                badgeEl.innerHTML = '<span class="dc-pill dc-pill-warning"><i class="bi bi-exclamation-triangle-fill"></i> Inkompatibel Minor (Evaluasi DPJP)</span>';
            } else {
                badgeEl.innerHTML = '<span class="dc-pill dc-pill-success"><i class="bi bi-check-circle-fill"></i> Kompatibel (Aman Transfusi)</span>';
            }
        }
    };

    [reqEl, unitEl, majorEl, minorEl, autoEl, dctEl].forEach((el) => {
        el?.addEventListener('change', updatePreview);
    });
    updatePreview();
});
</script>
@endpush

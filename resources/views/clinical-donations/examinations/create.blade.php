@extends('layouts.app')

@section('title', 'Catat Pemeriksaan Fisik Pra-Donor')

@section('content')
<section class="py-4 py-lg-5">
    <div class="container">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb mb-0 dc-caption">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('clinical.examinations.index') }}" class="text-decoration-none text-secondary">Pemeriksaan Fisik</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Catat Pemeriksaan</li>
                    </ol>
                </nav>
                <div class="dc-eyebrow">Validasi Medis Pra-Flebotomi</div>
                <h1 class="dc-title-1 mt-1 mb-1">Formulir Pemeriksaan Fisik Pendonor</h1>
                <p class="dc-caption mb-0">
                    Masukkan hasil pengukuran vital di lokasi sesuai standar keselamatan donor darah UDD PMI / Permenkes RI No. 91 Tahun 2015.
                </p>
            </div>

            <a href="{{ route('clinical.examinations.index') }}" class="btn btn-dc-secondary">
                <i class="bi bi-arrow-left"></i>
                Kembali ke Antrean
            </a>
        </div>

        @if ($errors->any())
            <div class="dc-card p-3 mb-4 border-danger-subtle bg-danger-subtle text-danger-emphasis" role="alert">
                <div class="fw-semibold small mb-1">
                    <i class="bi bi-exclamation-circle-fill me-1"></i>Periksa kembali data pemeriksaan fisik:
                </div>
                <ul class="mb-0 ps-3 small">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('clinical.examinations.store') }}" method="POST" id="physicalExamForm" novalidate>
            @csrf
            <input type="hidden" name="checkin_channel" value="{{ old('checkin_channel', $channel) }}">
            @if ($selectedBooking)
                <input type="hidden" name="donor_booking_id" value="{{ $selectedBooking->id }}">
            @endif
            @if ($selectedCommitment)
                <input type="hidden" name="donor_commitment_id" value="{{ $selectedCommitment->id }}">
            @endif

            <div class="row g-4 g-xl-5 align-items-start">
                <!-- Left Column: Donor Identity & Physical Vitals Form -->
                <div class="col-lg-8">
                    <!-- Section 1: Identitas Pendonor & Sumber Check-In -->
                    <div class="dc-card p-4 p-md-5 mb-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div>
                                <div class="dc-eyebrow">Bagian 01</div>
                                <h2 class="dc-title-2 mb-0 mt-1">Identitas Pendonor &amp; Jalur Kedatangan</h2>
                            </div>
                            <i class="bi bi-person-vcard text-danger fs-3"></i>
                        </div>

                        @if ($selectedBooking)
                            <div class="p-3 rounded-4 bg-success-subtle bg-opacity-50 border border-success-subtle mb-3">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <div>
                                        <span class="dc-pill dc-pill-success mb-1">
                                            <i class="bi bi-qr-code-scan"></i> Check-In Tiket Booking Terverifikasi
                                        </span>
                                        <div class="fw-bold text-dark mt-1">
                                            {{ $selectedBooking->booking_code }} &middot; {{ $selectedBooking->donor?->name }}
                                        </div>
                                        <div class="dc-caption dc-tabular">
                                            {{ $selectedBooking->schedule?->venue_name }} &middot; {{ $selectedBooking->session?->session_label }}
                                            &middot; Anamnesis 20/20 Lolos
                                        </div>
                                    </div>
                                    <span class="dc-blood-badge">{{ $selectedBooking->donor?->blood_group_label ?: '--' }}</span>
                                </div>
                            </div>
                            <input type="hidden" name="donor_id" value="{{ $selectedBooking->donor_id }}">
                        @elseif ($selectedCommitment)
                            <div class="p-3 rounded-4 bg-danger-subtle bg-opacity-50 border border-danger-subtle mb-3">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <div>
                                        <span class="dc-pill dc-pill-critical mb-1">
                                            <i class="bi bi-heart-pulse-fill"></i> Komitmen Donor Darurat Pasien
                                        </span>
                                        <div class="fw-bold text-dark mt-1">
                                            {{ $selectedCommitment->pledge_code }} &middot; {{ $selectedCommitment->donor?->name }}
                                        </div>
                                        <div class="dc-caption">
                                            Untuk Permohonan {{ $selectedCommitment->bloodRequest?->request_code }} ({{ $selectedCommitment->bloodRequest?->blood_group_label }} {{ $selectedCommitment->bloodRequest?->component_type?->value }})
                                        </div>
                                    </div>
                                    <span class="dc-blood-badge">{{ $selectedCommitment->donor?->blood_group_label ?: '--' }}</span>
                                </div>
                            </div>
                            <input type="hidden" name="donor_id" value="{{ $selectedCommitment->donor_id }}">
                        @else
                            <div class="mb-2">
                                <label for="donor_id" class="form-label">Pilih Akun Pendonor Terdaftar <span class="text-danger">*</span></label>
                                <select id="donor_id" name="donor_id" class="form-select @error('donor_id') is-invalid @enderror" required>
                                    <option value="">Pilih pendonor yang hadir di loket...</option>
                                    @foreach ($donors as $donorOption)
                                        <option
                                            value="{{ $donorOption->id }}"
                                            data-weight="{{ $donorOption->weight_kg }}"
                                            data-blood="{{ $donorOption->blood_group_label ?: '--' }}"
                                            @selected((int) old('donor_id', $selectedDonor?->id) === $donorOption->id)
                                        >
                                            {{ $donorOption->name }} ({{ $donorOption->blood_group_label ?: 'Belum diatur' }}) — {{ $donorOption->email }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('donor_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        @endif
                    </div>

                    <!-- Section 2: Pengukuran Tanda Vital & Kelayakan Fisik -->
                    <div class="dc-card p-4 p-md-5">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div>
                                <div class="dc-eyebrow">Bagian 02</div>
                                <h2 class="dc-title-2 mb-0 mt-1">Hasil Pengukuran Tanda Vital</h2>
                            </div>
                            <i class="bi bi-activity text-danger fs-3"></i>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="systolic_bp" class="form-label">Tekanan Darah Sistolik (Atas) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input
                                        type="number"
                                        id="systolic_bp"
                                        name="systolic_bp"
                                        value="{{ old('systolic_bp', 120) }}"
                                        min="50"
                                        max="250"
                                        class="form-control dc-tabular @error('systolic_bp') is-invalid @enderror"
                                        required
                                    >
                                    <span class="input-group-text bg-light dc-caption">mmHg</span>
                                </div>
                                <div class="dc-caption mt-1">Ambang layak PMI: <strong>{{ $thresholds['systolic_min'] }}–{{ $thresholds['systolic_max'] }} mmHg</strong></div>
                                @error('systolic_bp')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="diastolic_bp" class="form-label">Tekanan Darah Diastolik (Bawah) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input
                                        type="number"
                                        id="diastolic_bp"
                                        name="diastolic_bp"
                                        value="{{ old('diastolic_bp', 80) }}"
                                        min="30"
                                        max="160"
                                        class="form-control dc-tabular @error('diastolic_bp') is-invalid @enderror"
                                        required
                                    >
                                    <span class="input-group-text bg-light dc-caption">mmHg</span>
                                </div>
                                <div class="dc-caption mt-1">Ambang layak PMI: <strong>{{ $thresholds['diastolic_min'] }}–{{ $thresholds['diastolic_max'] }} mmHg</strong></div>
                                @error('diastolic_bp')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="hemoglobin_level" class="form-label">Kadar Hemoglobin (Hb) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input
                                        type="number"
                                        step="0.1"
                                        id="hemoglobin_level"
                                        name="hemoglobin_level"
                                        value="{{ old('hemoglobin_level', 13.8) }}"
                                        min="5.0"
                                        max="25.0"
                                        class="form-control dc-tabular @error('hemoglobin_level') is-invalid @enderror"
                                        required
                                    >
                                    <span class="input-group-text bg-light dc-caption">g/dL</span>
                                </div>
                                <div class="dc-caption mt-1">Ambang layak PMI: <strong>{{ number_format($thresholds['hb_min'], 1) }}–{{ number_format($thresholds['hb_max'], 1) }} g/dL</strong></div>
                                @error('hemoglobin_level')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="weight_kg" class="form-label">Berat Badan Terukur <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input
                                        type="number"
                                        step="0.1"
                                        id="weight_kg"
                                        name="weight_kg"
                                        value="{{ old('weight_kg', $selectedDonor?->weight_kg ?? 60) }}"
                                        min="30.0"
                                        max="250.0"
                                        class="form-control dc-tabular @error('weight_kg') is-invalid @enderror"
                                        required
                                    >
                                    <span class="input-group-text bg-light dc-caption">kg</span>
                                </div>
                                <div class="dc-caption mt-1">Min. <strong>45 kg</strong> (350 ml) &middot; ≥ <strong>50 kg</strong> (450 ml)</div>
                                @error('weight_kg')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="body_temperature_c" class="form-label">Suhu Tubuh <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input
                                        type="number"
                                        step="0.1"
                                        id="body_temperature_c"
                                        name="body_temperature_c"
                                        value="{{ old('body_temperature_c', 36.6) }}"
                                        min="34.0"
                                        max="42.0"
                                        class="form-control dc-tabular @error('body_temperature_c') is-invalid @enderror"
                                        required
                                    >
                                    <span class="input-group-text bg-light dc-caption">°C</span>
                                </div>
                                <div class="dc-caption mt-1">Rentang normal: <strong>{{ number_format($thresholds['temp_min'], 1) }}–{{ number_format($thresholds['temp_max'], 1) }} °C</strong></div>
                                @error('body_temperature_c')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="pulse_bpm" class="form-label">Denyut Nadi <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input
                                        type="number"
                                        id="pulse_bpm"
                                        name="pulse_bpm"
                                        value="{{ old('pulse_bpm', 76) }}"
                                        min="35"
                                        max="180"
                                        class="form-control dc-tabular @error('pulse_bpm') is-invalid @enderror"
                                        required
                                    >
                                    <span class="input-group-text bg-light dc-caption">bpm</span>
                                </div>
                                <div class="dc-caption mt-1">Rentang normal: <strong>{{ $thresholds['pulse_min'] }}–{{ $thresholds['pulse_max'] }} bpm</strong></div>
                                @error('pulse_bpm')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 pt-2">
                                <div class="p-3 rounded-4 border bg-light d-flex align-items-center justify-content-between gap-3">
                                    <div>
                                        <label for="arm_skin_healthy" class="fw-semibold small text-dark mb-0 d-block">
                                            Kondisi Kulit Lengan Venipunktur (Fossa Cubiti) Sehat
                                        </label>
                                        <span class="dc-caption">Bebas ruam kulit, luka terbuka, memar parah, atau tanda infeksi di area penyadapan.</span>
                                    </div>
                                    <div class="form-check form-switch m-0">
                                        <input type="hidden" name="arm_skin_healthy" value="0">
                                        <input
                                            class="form-check-input"
                                            type="checkbox"
                                            role="switch"
                                            id="arm_skin_healthy"
                                            name="arm_skin_healthy"
                                            value="1"
                                            @checked(old('arm_skin_healthy', true))
                                        >
                                    </div>
                                </div>
                            </div>

                            <div class="col-12">
                                <div class="form-check">
                                    <input
                                        class="form-check-input"
                                        type="checkbox"
                                        id="override_deferral_type"
                                        name="override_deferral_type"
                                        value="deferred_permanent"
                                        @checked(old('override_deferral_type') === 'deferred_permanent')
                                    >
                                    <label class="form-check-label small text-secondary" for="override_deferral_type">
                                        Tetapkan penundaan permanen (*Tidak Layak Medis*) berdasarkan temuan klinis dokter pemeriksa.
                                    </label>
                                </div>
                            </div>

                            <div class="col-12">
                                <label for="clinical_notes" class="form-label">Catatan Klinis Pemeriksa <span class="text-muted fw-normal">(Opsional)</span></label>
                                <textarea
                                    id="clinical_notes"
                                    name="clinical_notes"
                                    rows="3"
                                    class="form-control @error('clinical_notes') is-invalid @enderror"
                                    placeholder="Catatan kondisi vena, edukasi zat besi bila Hb rendah, atau rekomendasi klinis..."
                                >{{ old('clinical_notes') }}</textarea>
                                @error('clinical_notes')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Sticky Live Eligibility Evaluator -->
                <div class="col-lg-4">
                    <div class="dc-card p-4 position-sticky" style="top: 5.5rem;">
                        <div class="dc-eyebrow mb-2">Evaluasi Kelayakan Real-Time</div>
                        <div class="mb-3" id="liveDecisionBadge">
                            <span class="dc-pill dc-pill-success">
                                <i class="bi bi-check-circle-fill"></i> Lolos Layak Flebotomi
                            </span>
                        </div>

                        <div class="vstack gap-2 small mb-4 dc-tabular" id="liveVitalChecklist">
                            <div class="d-flex justify-content-between" id="chkBp">
                                <span class="text-secondary">Tekanan Darah</span>
                                <strong class="text-success">120/80 mmHg</strong>
                            </div>
                            <div class="d-flex justify-content-between" id="chkHb">
                                <span class="text-secondary">Hemoglobin (Hb)</span>
                                <strong class="text-success">13.8 g/dL</strong>
                            </div>
                            <div class="d-flex justify-content-between" id="chkWeight">
                                <span class="text-secondary">Berat Badan</span>
                                <strong class="text-success">60.0 kg</strong>
                            </div>
                            <div class="d-flex justify-content-between" id="chkTemp">
                                <span class="text-secondary">Suhu Tubuh</span>
                                <strong class="text-success">36.6 °C</strong>
                            </div>
                            <div class="d-flex justify-content-between" id="chkPulse">
                                <span class="text-secondary">Denyut Nadi</span>
                                <strong class="text-success">76 bpm</strong>
                            </div>
                            <div class="pt-2 border-top d-flex justify-content-between" id="chkBag">
                                <span class="text-secondary">Rekomendasi Kantong</span>
                                <strong class="text-dark">450 ml</strong>
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-dc-primary btn-lg">
                                <i class="bi bi-shield-check"></i>
                                Simpan Hasil Pemeriksaan
                            </button>
                            <a href="{{ route('clinical.examinations.index') }}" class="btn btn-dc-secondary">
                                Batal
                            </a>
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
    const sysEl = document.getElementById('systolic_bp');
    const diaEl = document.getElementById('diastolic_bp');
    const hbEl = document.getElementById('hemoglobin_level');
    const wtEl = document.getElementById('weight_kg');
    const tmpEl = document.getElementById('body_temperature_c');
    const plsEl = document.getElementById('pulse_bpm');
    const armEl = document.getElementById('arm_skin_healthy');
    const permEl = document.getElementById('override_deferral_type');
    const donorSelect = document.getElementById('donor_id');

    const badgeEl = document.getElementById('liveDecisionBadge');

    const setRow = (id, text, ok) => {
        const strong = document.querySelector(`#${id} strong`);
        if (!strong) return;
        strong.textContent = text;
        strong.className = ok ? 'text-success' : 'text-danger';
    };

    const evaluateLive = () => {
        const sys = parseInt(sysEl?.value || '0', 10);
        const dia = parseInt(diaEl?.value || '0', 10);
        const hb = parseFloat(hbEl?.value || '0');
        const wt = parseFloat(wtEl?.value || '0');
        const tmp = parseFloat(tmpEl?.value || '0');
        const pls = parseInt(plsEl?.value || '0', 10);
        const armOk = armEl ? armEl.checked : true;
        const perm = permEl ? permEl.checked : false;

        const bpOk = sys >= 90 && sys <= 160 && dia >= 60 && dia <= 100 && dia < sys;
        const hbOk = hb >= 12.5 && hb <= 17.0;
        const wtOk = wt >= 45.0;
        const tmpOk = tmp >= 36.0 && tmp <= 37.5;
        const plsOk = pls >= 50 && pls <= 100;

        setRow('chkBp', `${sys || 0}/${dia || 0} mmHg`, bpOk);
        setRow('chkHb', `${Number.isNaN(hb) ? '0.0' : hb.toFixed(1)} g/dL`, hbOk);
        setRow('chkWeight', `${Number.isNaN(wt) ? '0.0' : wt.toFixed(1)} kg`, wtOk);
        setRow('chkTemp', `${Number.isNaN(tmp) ? '0.0' : tmp.toFixed(1)} °C`, tmpOk);
        setRow('chkPulse', `${pls || 0} bpm`, plsOk);

        const allOk = bpOk && hbOk && wtOk && tmpOk && plsOk && armOk && !perm;
        const bagStrong = document.querySelector('#chkBag strong');
        if (bagStrong) {
            bagStrong.textContent = allOk ? (wt >= 50.0 ? '450 ml' : '350 ml') : 'Ditunda';
            bagStrong.className = allOk ? 'text-dark' : 'text-danger';
        }

        if (badgeEl) {
            if (perm) {
                badgeEl.innerHTML = '<span class="dc-pill dc-pill-critical"><i class="bi bi-x-octagon-fill"></i> Tidak Layak Medis</span>';
            } else if (allOk) {
                badgeEl.innerHTML = '<span class="dc-pill dc-pill-success"><i class="bi bi-check-circle-fill"></i> Lolos Layak Flebotomi</span>';
            } else {
                badgeEl.innerHTML = '<span class="dc-pill dc-pill-warning"><i class="bi bi-clock-history"></i> Ditunda Sementara</span>';
            }
        }
    };

    donorSelect?.addEventListener('change', () => {
        const opt = donorSelect.options[donorSelect.selectedIndex];
        if (opt?.dataset?.weight && wtEl) {
            wtEl.value = opt.dataset.weight;
            evaluateLive();
        }
    });

    [sysEl, diaEl, hbEl, wtEl, tmpEl, plsEl, armEl, permEl].forEach((el) => {
        el?.addEventListener('input', evaluateLive);
        el?.addEventListener('change', evaluateLive);
    });

    evaluateLive();
});
</script>
@endpush

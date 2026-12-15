@extends('layouts.app')

@section('title', 'Catat Pengambilan Darah (Flebotomi)')

@section('content')
@php
    $activeExamId = old('physical_examination_id', $selectedExam?->id);
    $defaultVolume = (int) old('volume_ml', $selectedExam?->recommended_bag_volume_ml ?? 350);
@endphp

<section class="py-4 py-lg-5">
    <div class="container" style="max-width: 58rem;">
        <!-- Header -->
        <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 mb-4">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb mb-0 dc-caption">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('clinical.donations.index') }}" class="text-decoration-none text-secondary">Flebotomi &amp; Barcode</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Catat Penyadapan</li>
                    </ol>
                </nav>
                <div class="dc-eyebrow">Ruang Flebotomi UDD PMI</div>
                <h1 class="dc-title-1 mt-1 mb-0">Catat Pengambilan Darah &amp; Barcode Kantong</h1>
            </div>

            <a href="{{ route('clinical.donations.index') }}" class="btn btn-dc-secondary">
                <i class="bi bi-arrow-left"></i>
                Kembali
            </a>
        </div>

        @if ($readyExaminations->isEmpty())
            <div class="dc-card p-4 p-md-5 text-center">
                <i class="bi bi-clipboard2-pulse text-danger fs-1 d-block mb-2"></i>
                <h2 class="dc-title-2 mb-2">Belum Ada Antrean Siap Flebotomi</h2>
                <p class="text-secondary mb-4">
                    Setiap pendonor wajib lolos pemeriksaan fisik pra-donor (tensi, Hb, berat badan, suhu) terlebih dahulu sebelum masuk kursi sadap.
                </p>
                <a href="{{ route('clinical.examinations.create') }}" class="btn btn-dc-primary">
                    <i class="bi bi-plus-lg"></i>
                    Mulai Pemeriksaan Fisik Pra-Donor
                </a>
            </div>
        @else
            <form action="{{ route('clinical.donations.store') }}" method="POST" class="dc-card p-4 p-md-5">
                @csrf

                <!-- Step 1: Select Eligible Pre-Donor Examination -->
                <div class="mb-4 pb-4 border-bottom">
                    <div class="dc-eyebrow mb-2">1. Pilih Rekam Pemeriksaan Fisik Layak</div>
                    <label for="physical_examination_id" class="form-label fw-semibold">Pendonor Lolos Skrining Fisik <span class="text-danger">*</span></label>
                    <select
                        name="physical_examination_id"
                        id="physical_examination_id"
                        class="form-select @error('physical_examination_id') is-invalid @enderror"
                        required
                    >
                        <option value="">-- Pilih pendonor dari antrean layak flebotomi --</option>
                        @foreach ($readyExaminations as $exam)
                            <option
                                value="{{ $exam->id }}"
                                data-volume="{{ $exam->recommended_bag_volume_ml ?? 350 }}"
                                data-blood-group="{{ $exam->donor?->blood_group_label ?: 'Belum diisi' }}"
                                data-hb="{{ number_format($exam->hemoglobin_level, 1) }}"
                                data-bp="{{ $exam->blood_pressure_label }}"
                                @selected((string) $activeExamId === (string) $exam->id)
                            >
                                {{ $exam->exam_code }} — {{ $exam->donor?->name }} ({{ $exam->donor?->blood_group_label ?: '--' }}) | Hb {{ number_format($exam->hemoglobin_level, 1) }} g/dL | Rek. {{ $exam->recommended_bag_volume_ml ?? 350 }} ml
                            </option>
                        @endforeach
                    </select>
                    @error('physical_examination_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                    <div id="examPreviewStrip" class="p-3 rounded-4 bg-light border mt-3 small {{ $selectedExam ? '' : 'd-none' }}">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div>
                                <span class="text-secondary">Golongan Darah:</span>
                                <strong class="text-danger ms-1" id="previewBloodGroup">{{ $selectedExam?->donor?->blood_group_label ?: '--' }}</strong>
                                <span class="text-secondary ms-3">Tensi:</span>
                                <strong class="text-dark ms-1 dc-tabular" id="previewBp">{{ $selectedExam?->blood_pressure_label ?? '-' }}</strong>
                                <span class="text-secondary ms-3">Hemoglobin:</span>
                                <strong class="text-dark ms-1 dc-tabular" id="previewHb">{{ $selectedExam ? number_format($selectedExam->hemoglobin_level, 1) . ' g/dL' : '-' }}</strong>
                            </div>
                            <span class="dc-pill dc-pill-success">
                                <i class="bi bi-check-circle-fill"></i> Lolos Fisik
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Step 2: Bag Barcode & Component Specification -->
                <div class="mb-4 pb-4 border-bottom">
                    <div class="dc-eyebrow mb-3">2. Identitas Barcode Fisik &amp; Spesifikasi Kantong</div>
                    <div class="row g-3">
                        <div class="col-md-7">
                            <label for="bag_barcode" class="form-label fw-semibold">Nomor Barcode Fisik Kantong</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="bi bi-upc-scan text-danger"></i></span>
                                <input
                                    type="text"
                                    name="bag_barcode"
                                    id="bag_barcode"
                                    value="{{ old('bag_barcode', $suggestedBarcode) }}"
                                    class="form-control dc-tabular text-uppercase @error('bag_barcode') is-invalid @enderror"
                                    placeholder="Contoh: DC-FLB-261210-A1B2C"
                                >
                                <button type="button" id="btnGenerateBarcode" class="btn btn-outline-secondary" title="Buat kode barcode acak unik">
                                    <i class="bi bi-shuffle"></i> Acak
                                </button>
                                @error('bag_barcode')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="dc-caption mt-1">Pindai barcode stiker kantong PMI atau biarkan kode otomatis unik terisi.</div>
                        </div>

                        <div class="col-md-5">
                            <label for="component_type" class="form-label fw-semibold">Target Fraksi Komponen <span class="text-danger">*</span></label>
                            <select name="component_type" id="component_type" class="form-select @error('component_type') is-invalid @enderror" required>
                                @foreach ($components as $comp)
                                    <option value="{{ $comp->value }}" @selected(old('component_type', 'PRC') === $comp->value)>
                                        {{ $comp->label() }}
                                    </option>
                                @endforeach
                            </select>
                            @error('component_type')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="bag_type" class="form-label fw-semibold">Tipe Kantong Darah <span class="text-danger">*</span></label>
                            <select name="bag_type" id="bag_type" class="form-select @error('bag_type') is-invalid @enderror" required>
                                @foreach ($bagTypeOptions as $val => $label)
                                    <option value="{{ $val }}" @selected(old('bag_type', 'triple') === $val)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('bag_type')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-3">
                            <label for="volume_ml" class="form-label fw-semibold">Volume Sadap <span class="text-danger">*</span></label>
                            <select name="volume_ml" id="volume_ml" class="form-select dc-tabular @error('volume_ml') is-invalid @enderror" required>
                                <option value="250" @selected($defaultVolume === 250)>250 ml (Aferesis/Khusus)</option>
                                <option value="350" @selected($defaultVolume === 350)>350 ml (Standar)</option>
                                <option value="450" @selected($defaultVolume === 450)>450 ml (Maksimal)</option>
                            </select>
                            @error('volume_ml')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-3">
                            <label for="duration_minutes" class="form-label fw-semibold">Durasi (Menit) <span class="text-danger">*</span></label>
                            <input
                                type="number"
                                name="duration_minutes"
                                id="duration_minutes"
                                min="3"
                                max="45"
                                value="{{ old('duration_minutes', 10) }}"
                                class="form-control dc-tabular @error('duration_minutes') is-invalid @enderror"
                                required
                            >
                            @error('duration_minutes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Step 3: Venipuncture & Post-Donation Observation -->
                <div class="mb-4">
                    <div class="dc-eyebrow mb-3">3. Prosedur Flebotomi &amp; Observasi Pasca-Donor</div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="venipuncture_arm" class="form-label fw-semibold">Lengan Venipungsi <span class="text-danger">*</span></label>
                            <select name="venipuncture_arm" id="venipuncture_arm" class="form-select @error('venipuncture_arm') is-invalid @enderror" required>
                                <option value="left" @selected(old('venipuncture_arm', 'left') === 'left')>Lengan Kiri</option>
                                <option value="right" @selected(old('venipuncture_arm') === 'right')>Lengan Kanan</option>
                            </select>
                            @error('venipuncture_arm')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-8">
                            <label for="donor_reaction" class="form-label fw-semibold">Reaksi Klinis Pasca-Sadap <span class="text-danger">*</span></label>
                            <select name="donor_reaction" id="donor_reaction" class="form-select @error('donor_reaction') is-invalid @enderror" required>
                                @foreach ($reactionOptions as $val => $label)
                                    <option value="{{ $val }}" @selected(old('donor_reaction', 'none') === $val)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('donor_reaction')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label for="reaction_notes" class="form-label fw-semibold">Catatan Flebotomis / Observasi Pemulihan</label>
                            <textarea
                                name="reaction_notes"
                                id="reaction_notes"
                                rows="3"
                                class="form-control @error('reaction_notes') is-invalid @enderror"
                                placeholder="Contoh: Aliran darah lancar, perban steril terpasang baik, pendonor beristirahat 15 menit tanpa keluhan."
                            >{{ old('reaction_notes') }}</textarea>
                            @error('reaction_notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Automatic Sync Info Callout -->
                <div class="p-3 rounded-4 bg-info-subtle bg-opacity-50 border border-info-subtle small text-info-emphasis mb-4 d-flex align-items-start gap-2">
                    <i class="bi bi-info-circle-fill fs-5 mt-1"></i>
                    <div>
                        <strong>Sinkronisasi Otomatis Pasca-Simpan:</strong> Sistem akan memperbarui tanggal donor terakhir pendonor (<em>cooldown</em> 60 hari), menutup tiket reservasi/komitmen terkait menjadi <strong>Selesai Donor</strong>, dan memasukkan barcode kantong ke antrean <strong>Uji Lab IMLTD</strong>.
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('clinical.donations.index') }}" class="btn btn-dc-secondary">Batal</a>
                    <button type="submit" class="btn btn-dc-primary">
                        <i class="bi bi-check2-circle"></i>
                        Simpan Flebotomi &amp; Cetak Label Barcode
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
    const examSelect = document.getElementById('physical_examination_id');
    const volumeSelect = document.getElementById('volume_ml');
    const previewStrip = document.getElementById('examPreviewStrip');
    const previewBloodGroup = document.getElementById('previewBloodGroup');
    const previewBp = document.getElementById('previewBp');
    const previewHb = document.getElementById('previewHb');

    if (examSelect) {
        examSelect.addEventListener('change', function () {
            const opt = examSelect.options[examSelect.selectedIndex];
            if (!opt || !opt.value) {
                if (previewStrip) previewStrip.classList.add('d-none');
                return;
            }
            const recVol = opt.getAttribute('data-volume');
            if (volumeSelect && recVol) {
                volumeSelect.value = recVol;
            }
            if (previewBloodGroup) previewBloodGroup.textContent = opt.getAttribute('data-blood-group') || '--';
            if (previewBp) previewBp.textContent = opt.getAttribute('data-bp') || '-';
            if (previewHb) previewHb.textContent = (opt.getAttribute('data-hb') || '-') + ' g/dL';
            if (previewStrip) previewStrip.classList.remove('d-none');
        });
    }

    const genBtn = document.getElementById('btnGenerateBarcode');
    const barcodeInput = document.getElementById('bag_barcode');
    if (genBtn && barcodeInput) {
        genBtn.addEventListener('click', function () {
            const now = new Date();
            const yy = String(now.getFullYear()).slice(-2);
            const mm = String(now.getMonth() + 1).padStart(2, '0');
            const dd = String(now.getDate()).padStart(2, '0');
            const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
            let suffix = '';
            for (let i = 0; i < 5; i++) {
                suffix += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            barcodeInput.value = 'DC-FLB-' + yy + mm + dd + '-' + suffix;
        });
    }
});
</script>
@endpush

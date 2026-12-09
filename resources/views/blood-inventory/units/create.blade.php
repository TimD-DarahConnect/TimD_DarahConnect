@extends('layouts.app')

@section('title', 'Tambah Kantong Stok Darah Lolos Lab')

@section('content')
<section class="py-4 py-lg-5">
    <div class="container">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb mb-0 dc-caption">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('inventory.units.index') }}" class="text-decoration-none text-secondary">Inventori Stok</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Registrasi Kantong Masuk</li>
                    </ol>
                </nav>
                <div class="dc-eyebrow">Penerimaan Inventori Rantai Dingin</div>
                <h1 class="dc-title-1 mt-1 mb-1">Tambah Kantong Darah Lolos Lab</h1>
                <p class="dc-caption mb-0">
                    Masukkan nomor barcode kantong darah Non-Reaktif IMLTD beserta unit kulkas penyimpanan, suhu terukur, dan tanggal kedaluwarsa komponen.
                </p>
            </div>

            <a href="{{ route('inventory.units.index') }}" class="btn btn-dc-secondary">
                <i class="bi bi-arrow-left"></i>
                Kembali ke Inventori
            </a>
        </div>

        @if ($errors->any())
            <div class="dc-card p-3 mb-4 border-danger-subtle bg-danger-subtle text-danger-emphasis" role="alert">
                <div class="fw-semibold small mb-1">
                    <i class="bi bi-exclamation-circle-fill me-1"></i>Periksa kembali data kantong darah:
                </div>
                <ul class="mb-0 ps-3 small">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('inventory.units.store') }}" method="POST" id="bloodUnitForm" novalidate>
            @csrf

            <div class="row g-4 g-xl-5 align-items-start">
                <div class="col-lg-8">
                    <!-- Section 1: Identitas Kantong & Golongan -->
                    <div class="dc-card p-4 p-md-5 mb-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div>
                                <div class="dc-eyebrow">Bagian 01</div>
                                <h2 class="dc-title-2 mb-0 mt-1">Identitas Barcode &amp; Komponen Darah</h2>
                            </div>
                            <i class="bi bi-upc-scan text-danger fs-3"></i>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="bag_barcode" class="form-label">Nomor Barcode Fisik Kantong <span class="text-danger">*</span></label>
                                <input
                                    type="text"
                                    id="bag_barcode"
                                    name="bag_barcode"
                                    value="{{ old('bag_barcode', $suggestedBarcode) }}"
                                    class="form-control dc-tabular text-uppercase @error('bag_barcode') is-invalid @enderror"
                                    placeholder="DC-BAG-261204-XXXXX"
                                    required
                                >
                                @error('bag_barcode')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="imltd_lab_ref" class="form-label">No. Referensi Lolos Lab IMLTD <span class="text-danger">*</span></label>
                                <input
                                    type="text"
                                    id="imltd_lab_ref"
                                    name="imltd_lab_ref"
                                    value="{{ old('imltd_lab_ref', 'IMLTD-'.now()->format('Ymd').'-NR01') }}"
                                    class="form-control dc-tabular text-uppercase @error('imltd_lab_ref') is-invalid @enderror"
                                    placeholder="IMLTD-BDG-2026-XXXX"
                                    required
                                >
                                @error('imltd_lab_ref')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-4">
                                <label for="component_type" class="form-label">Jenis Komponen <span class="text-danger">*</span></label>
                                <select id="component_type" name="component_type" class="form-select @error('component_type') is-invalid @enderror" required>
                                    @foreach ($components as $comp)
                                        <option value="{{ $comp->value }}" @selected(old('component_type', 'PRC') === $comp->value)>
                                            {{ $comp->label() }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label for="blood_type" class="form-label">Golongan ABO <span class="text-danger">*</span></label>
                                <select id="blood_type" name="blood_type" class="form-select @error('blood_type') is-invalid @enderror" required>
                                    @foreach ($bloodTypes as $bt)
                                        <option value="{{ $bt->value }}" @selected(old('blood_type', 'O') === $bt->value)>{{ $bt->value }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label for="rhesus" class="form-label">Faktor Rhesus <span class="text-danger">*</span></label>
                                <select id="rhesus" name="rhesus" class="form-select @error('rhesus') is-invalid @enderror" required>
                                    @foreach ($rhesusTypes as $rh)
                                        <option value="{{ $rh->value }}" @selected(old('rhesus', '+') === $rh->value)>{{ $rh->label() }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label for="volume_ml" class="form-label">Volume Kantong <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input
                                        type="number"
                                        id="volume_ml"
                                        name="volume_ml"
                                        value="{{ old('volume_ml', 250) }}"
                                        min="50"
                                        max="600"
                                        class="form-control dc-tabular @error('volume_ml') is-invalid @enderror"
                                        required
                                    >
                                    <span class="input-group-text bg-light dc-caption">ml</span>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <label for="collection_date" class="form-label">Tanggal Sadap <span class="text-danger">*</span></label>
                                <input
                                    type="date"
                                    id="collection_date"
                                    name="collection_date"
                                    value="{{ old('collection_date', today()->toDateString()) }}"
                                    max="{{ today()->toDateString() }}"
                                    class="form-control dc-tabular @error('collection_date') is-invalid @enderror"
                                    required
                                >
                            </div>

                            <div class="col-md-4">
                                <label for="expires_at" class="form-label">Tanggal Kedaluwarsa</label>
                                <input
                                    type="date"
                                    id="expires_at"
                                    name="expires_at"
                                    value="{{ old('expires_at', today()->addDays(42)->toDateString()) }}"
                                    class="form-control dc-tabular @error('expires_at') is-invalid @enderror"
                                >
                                <div class="dc-caption mt-1" id="shelfLifeHint">Otomatis 42 hari sejak sadap (PRC).</div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Lokasi Kulkas & Suhu Rantai Dingin -->
                    <div class="dc-card p-4 p-md-5">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div>
                                <div class="dc-eyebrow">Bagian 02</div>
                                <h2 class="dc-title-2 mb-0 mt-1">Kulkas Penyimpanan &amp; Audit Suhu</h2>
                            </div>
                            <i class="bi bi-thermometer-snow text-danger fs-3"></i>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-7">
                                <label for="storage_unit_code" class="form-label">Kode Kulkas / Freezer &amp; Rak <span class="text-danger">*</span></label>
                                <input
                                    type="text"
                                    id="storage_unit_code"
                                    name="storage_unit_code"
                                    value="{{ old('storage_unit_code', 'REF-PRC-01 / Rak A1') }}"
                                    class="form-control @error('storage_unit_code') is-invalid @enderror"
                                    placeholder="Contoh: REF-PRC-01 / Rak A1 atau FRZ-FFP-01"
                                    required
                                >
                            </div>

                            <div class="col-md-5">
                                <label for="storage_temperature_c" class="form-label">Suhu Kulkas Terukur <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input
                                        type="number"
                                        step="0.1"
                                        id="storage_temperature_c"
                                        name="storage_temperature_c"
                                        value="{{ old('storage_temperature_c', 4.0) }}"
                                        class="form-control dc-tabular @error('storage_temperature_c') is-invalid @enderror"
                                        required
                                    >
                                    <span class="input-group-text bg-light dc-caption">°C</span>
                                </div>
                                <div class="dc-caption mt-1" id="tempStandardHint">Standar: 2–6 °C (Blood Bank Refrigerator)</div>
                            </div>

                            <div class="col-12">
                                <label for="notes" class="form-label">Catatan Logistik <span class="text-muted fw-normal">(Opsional)</span></label>
                                <textarea
                                    id="notes"
                                    name="notes"
                                    rows="2"
                                    class="form-control"
                                    placeholder="Catatan pemeriksaan fisik kantong (bebas hemolisis, segel utuh)..."
                                >{{ old('notes') }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Sticky Cold-Chain Verification Summary -->
                <div class="col-lg-4">
                    <div class="dc-card p-4 position-sticky" style="top: 5.5rem;">
                        <div class="d-flex align-items-center justify-content-between pb-3 mb-3 border-bottom">
                            <div>
                                <div class="dc-eyebrow">Pratinjau Rantai Dingin</div>
                                <div class="fw-bold text-dark dc-tabular mt-1" id="previewCompLabel">Packed Red Cells (PRC)</div>
                            </div>
                            <span class="dc-blood-badge" id="previewBloodBadge">O+</span>
                        </div>

                        <div class="vstack gap-2 small mb-4 dc-tabular">
                            <div class="d-flex justify-content-between">
                                <span class="text-secondary">Standar Suhu</span>
                                <strong class="text-dark text-end" id="previewTempRange">2–6 °C</strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-secondary">Status Suhu Input</span>
                                <strong class="text-success" id="previewTempStatus">Sesuai Standar</strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-secondary">Umur Simpan Maks.</span>
                                <strong class="text-dark" id="previewShelfDays">42 Hari</strong>
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-dc-primary btn-lg">
                                <i class="bi bi-box-arrow-in-down"></i>
                                Simpan ke Inventori Kulkas
                            </button>
                            <a href="{{ route('inventory.units.index') }}" class="btn btn-dc-secondary">Batal</a>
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
    const meta = @json($componentMeta);
    const compEl = document.getElementById('component_type');
    const btEl = document.getElementById('blood_type');
    const rhEl = document.getElementById('rhesus');
    const volEl = document.getElementById('volume_ml');
    const colDateEl = document.getElementById('collection_date');
    const expDateEl = document.getElementById('expires_at');
    const tempEl = document.getElementById('storage_temperature_c');

    const previewBadge = document.getElementById('previewBloodBadge');
    const previewCompLabel = document.getElementById('previewCompLabel');
    const previewTempRange = document.getElementById('previewTempRange');
    const previewTempStatus = document.getElementById('previewTempStatus');
    const previewShelfDays = document.getElementById('previewShelfDays');
    const shelfLifeHint = document.getElementById('shelfLifeHint');
    const tempStandardHint = document.getElementById('tempStandardHint');

    const computeExpiry = (dateStr, days) => {
        if (!dateStr) return '';
        const d = new Date(`${dateStr}T00:00:00`);
        d.setDate(d.getDate() + days);
        return d.toISOString().slice(0, 10);
    };

    const syncColdChain = (updateDefaults = false) => {
        const comp = compEl?.value || 'PRC';
        const info = meta[comp];
        if (!info) return;

        if (previewBadge) previewBadge.textContent = `${btEl?.value || 'O'}${rhEl?.value || '+'}`;
        if (previewCompLabel) previewCompLabel.textContent = info.label;
        if (previewTempRange) previewTempRange.textContent = `${info.temp_min} s.d. ${info.temp_max} °C`;
        if (previewShelfDays) previewShelfDays.textContent = `${info.shelf_life_days} Hari`;
        if (shelfLifeHint) shelfLifeHint.textContent = `Otomatis ${info.shelf_life_days} hari sejak sadap (${comp}).`;
        if (tempStandardHint) tempStandardHint.textContent = `Standar: ${info.temp_label}`;

        if (updateDefaults) {
            if (tempEl) tempEl.value = info.default_temp;
            if (volEl) volEl.value = info.default_volume;
            if (expDateEl && colDateEl?.value) {
                expDateEl.value = computeExpiry(colDateEl.value, info.shelf_life_days);
            }
        }

        const temp = parseFloat(tempEl?.value || '0');
        const tempOk = !Number.isNaN(temp) && temp >= info.temp_min && temp <= info.temp_max;
        if (previewTempStatus) {
            previewTempStatus.textContent = tempOk ? 'Sesuai Standar' : 'Di Luar Rentang!';
            previewTempStatus.className = tempOk ? 'text-success' : 'text-danger';
        }
    };

    compEl?.addEventListener('change', () => syncColdChain(true));
    colDateEl?.addEventListener('change', () => {
        const info = meta[compEl?.value || 'PRC'];
        if (info && expDateEl && colDateEl.value) {
            expDateEl.value = computeExpiry(colDateEl.value, info.shelf_life_days);
        }
    });
    [btEl, rhEl, tempEl].forEach((el) => {
        el?.addEventListener('input', () => syncColdChain(false));
        el?.addEventListener('change', () => syncColdChain(false));
    });

    syncColdChain(false);
});
</script>
@endpush

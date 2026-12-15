@extends('layouts.app')

@section('title', 'Catat Mutasi Pengeluaran Stok Darah')

@section('content')
@php
    $activeUnitId = old('blood_unit_id', $selectedUnit?->id);
    $activeType = old('mutation_type', \App\Enums\InventoryMutationType::PATIENT_TRANSFUSION->value);
@endphp

<section class="py-4 py-lg-5">
    <div class="container" style="max-width: 58rem;">
        <!-- Header -->
        <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 mb-4">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb mb-0 dc-caption">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('inventory.mutations.index') }}" class="text-decoration-none text-secondary">Buku Mutasi</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Catat Mutasi Keluar</li>
                    </ol>
                </nav>
                <div class="dc-eyebrow">Transaksi Logistik Atomik UDD</div>
                <h1 class="dc-title-1 mt-1 mb-0">Catat Mutasi Pengeluaran Kantong Darah</h1>
            </div>

            <a href="{{ route('inventory.mutations.index') }}" class="btn btn-dc-secondary">
                <i class="bi bi-arrow-left"></i>
                Kembali
            </a>
        </div>

        @if ($mutableUnits->isEmpty())
            <div class="dc-card p-4 p-md-5 text-center">
                <i class="bi bi-snow2 text-danger fs-1 d-block mb-2"></i>
                <h2 class="dc-title-2 mb-2">Tidak Ada Kantong Stok Aktif</h2>
                <p class="text-secondary mb-4">
                    Tambahkan kantong darah lolos uji lab IMLTD ke inventori kulkas terlebih dahulu sebelum mencatat mutasi pengeluaran.
                </p>
                <a href="{{ route('inventory.units.create') }}" class="btn btn-dc-primary">
                    <i class="bi bi-plus-lg"></i>
                    Tambah Kantong ke Inventori
                </a>
            </div>
        @else
            <form action="{{ route('inventory.mutations.store') }}" method="POST" class="dc-card p-4 p-md-5">
                @csrf

                <!-- 1. Select Blood Unit (FEFO Ordered) -->
                <div class="mb-4 pb-4 border-bottom">
                    <div class="dc-eyebrow mb-2">1. Pilih Kantong Darah (Prioritas FEFO)</div>
                    <label for="blood_unit_id" class="form-label fw-semibold">Kantong Stok Inventori <span class="text-danger">*</span></label>
                    <select
                        name="blood_unit_id"
                        id="blood_unit_id"
                        class="form-select @error('blood_unit_id') is-invalid @enderror"
                        required
                    >
                        <option value="">-- Pilih kantong darah berdasarkan urutan kedaluwarsa terdekat (FEFO) --</option>
                        @foreach ($mutableUnits as $unit)
                            <option
                                value="{{ $unit->id }}"
                                data-temp="{{ number_format($unit->storage_temperature_c, 1) }}"
                                data-status="{{ $unit->status->label() }}"
                                data-expiry="{{ $unit->expires_at->translatedFormat('d M Y') }}"
                                data-expired="{{ $unit->is_expired ? '1' : '0' }}"
                                @selected((string) $activeUnitId === (string) $unit->id)
                            >
                                {{ $unit->bag_barcode }} — {{ $unit->blood_group_label }} {{ $unit->component_type->value }} ({{ $unit->volume_ml }} ml) | {{ $unit->status->label() }} | Exp. {{ $unit->expires_at->translatedFormat('d M Y') }}{{ $unit->is_expired ? ' [KEDALUWARSA]' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('blood_unit_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="dc-caption mt-1">
                        Kantong dengan tanggal kedaluwarsa paling dekat ditampilkan teratas mengikuti prinsip <strong>FEFO</strong>. Kantong kedaluwarsa otomatis dicegah keluar untuk transfusi/transfer.
                    </div>
                </div>

                <!-- 2. Mutation Type & Destination -->
                <div class="mb-4 pb-4 border-bottom">
                    <div class="dc-eyebrow mb-3">2. Jenis Mutasi &amp; Tujuan Pengeluaran</div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="mutation_type" class="form-label fw-semibold">Kategori Mutasi <span class="text-danger">*</span></label>
                            <select
                                name="mutation_type"
                                id="mutation_type"
                                class="form-select @error('mutation_type') is-invalid @enderror"
                                required
                            >
                                @foreach ($mutationTypes as $mt)
                                    <option value="{{ $mt->value }}" @selected($activeType === $mt->value)>
                                        {{ $mt->label() }}
                                    </option>
                                @endforeach
                            </select>
                            @error('mutation_type')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="reference_code" class="form-label fw-semibold">Nomor Referensi (BAST / SPD / BA Afkir)</label>
                            <input
                                type="text"
                                name="reference_code"
                                id="reference_code"
                                value="{{ old('reference_code') }}"
                                class="form-control dc-tabular text-uppercase @error('reference_code') is-invalid @enderror"
                                placeholder="Contoh: SPD-261211-001 atau BAST-014"
                            >
                            @error('reference_code')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="destination_facility_id" class="form-label fw-semibold">
                                Fasilitas Tujuan (RS / BDRS / UDD)
                                <span id="facilityReqStar" class="text-danger d-none">*</span>
                            </label>
                            <select
                                name="destination_facility_id"
                                id="destination_facility_id"
                                class="form-select @error('destination_facility_id') is-invalid @enderror"
                            >
                                <option value="">-- Opsional / Internal UDD --</option>
                                @foreach ($facilities as $fac)
                                    <option value="{{ $fac->id }}" @selected((string) old('destination_facility_id') === (string) $fac->id)>
                                        {{ $fac->name }} ({{ $fac->code }})
                                    </option>
                                @endforeach
                            </select>
                            @error('destination_facility_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="recipient_name" class="form-label fw-semibold">
                                Nama Pasien / Penerima / Petugas
                                <span id="recipientReqStar" class="text-danger">*</span>
                            </label>
                            <input
                                type="text"
                                name="recipient_name"
                                id="recipient_name"
                                value="{{ old('recipient_name') }}"
                                class="form-control @error('recipient_name') is-invalid @enderror"
                                placeholder="Contoh: Pasien Ny. Siti Aminah / Kurir BDRS"
                            >
                            @error('recipient_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- 3. Cold-Chain Handover Temperature & Audit Reason -->
                <div class="mb-4">
                    <div class="dc-eyebrow mb-3">3. Audit Suhu Keluar &amp; Catatan Berita Acara</div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="handover_temperature_c" class="form-label fw-semibold">Suhu Saat Keluar (°C)</label>
                            <div class="input-group">
                                <input
                                    type="number"
                                    step="0.1"
                                    name="handover_temperature_c"
                                    id="handover_temperature_c"
                                    value="{{ old('handover_temperature_c', $selectedUnit ? number_format($selectedUnit->storage_temperature_c, 1) : '') }}"
                                    class="form-control dc-tabular @error('handover_temperature_c') is-invalid @enderror"
                                    placeholder="4.0"
                                >
                                <span class="input-group-text">°C</span>
                                @error('handover_temperature_c')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-8">
                            <label for="reason_notes" class="form-label fw-semibold">
                                Keterangan / Alasan Berita Acara
                                <span id="reasonReqStar" class="text-danger d-none">*</span>
                            </label>
                            <textarea
                                name="reason_notes"
                                id="reason_notes"
                                rows="3"
                                class="form-control @error('reason_notes') is-invalid @enderror"
                                placeholder="Wajib diisi jika mutasi adalah Afkir/Kedaluwarsa/Rusak (misal: melewati masa simpan atau kebocoran selang)."
                            >{{ old('reason_notes') }}</textarea>
                            @error('reason_notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="p-3 rounded-4 bg-warning-subtle bg-opacity-50 border border-warning-subtle small text-warning-emphasis mb-4 d-flex align-items-start gap-2">
                    <i class="bi bi-shield-lock-fill fs-5 mt-1"></i>
                    <div>
                        <strong>Catatan Immutable &amp; Kunci Transaksi:</strong> Mutasi pengeluaran (<em>Transfusi Pasien</em>, <em>Transfer Faskes</em>, atau <em>Afkir</em>) bersifat permanen dan langsung memperbarui saldo kulkas secara atomik.
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('inventory.mutations.index') }}" class="btn btn-dc-secondary">Batal</a>
                    <button type="submit" class="btn btn-dc-primary">
                        <i class="bi bi-check2-circle"></i>
                        Simpan Mutasi Stok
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
    const typeSelect = document.getElementById('mutation_type');
    const unitSelect = document.getElementById('blood_unit_id');
    const tempInput = document.getElementById('handover_temperature_c');
    const facStar = document.getElementById('facilityReqStar');
    const recStar = document.getElementById('recipientReqStar');
    const reasonStar = document.getElementById('reasonReqStar');

    function syncRequirementHints() {
        if (!typeSelect) return;
        const val = typeSelect.value;
        if (facStar) facStar.classList.toggle('d-none', val !== 'inter_udd_transfer');
        if (recStar) recStar.classList.toggle('d-none', val !== 'patient_transfusion');
        if (reasonStar) reasonStar.classList.toggle('d-none', val !== 'expired_damaged');
    }

    if (typeSelect) {
        typeSelect.addEventListener('change', syncRequirementHints);
        syncRequirementHints();
    }

    if (unitSelect && tempInput) {
        unitSelect.addEventListener('change', function () {
            const opt = unitSelect.options[unitSelect.selectedIndex];
            if (!opt || !opt.value) return;
            const suggestedTemp = opt.getAttribute('data-temp');
            if (suggestedTemp && tempInput.value === '') {
                tempInput.value = suggestedTemp;
            }
            if (opt.getAttribute('data-expired') === '1' && typeSelect) {
                typeSelect.value = 'expired_damaged';
                syncRequirementHints();
            }
        });
    }
});
</script>
@endpush

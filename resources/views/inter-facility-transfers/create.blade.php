@extends('layouts.app')

@section('title', 'Buat Surat Permintaan Darah (SPD) Transfer')

@section('content')
<section class="py-4 py-lg-5">
    <div class="container">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb mb-0 dc-caption">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('transfers.index') }}" class="text-decoration-none text-secondary">Transfer BDRS</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Buat SPD Resmi</li>
                    </ol>
                </nav>
                <div class="dc-eyebrow">Pengajuan Droping Bank Darah Rumah Sakit</div>
                <h1 class="dc-title-1 mt-1 mb-1">Buat Surat Permintaan Darah (SPD)</h1>
                <p class="dc-caption mb-0">
                    Ajukan kebutuhan transfer stok darah resmi dari <strong>{{ $hospitalFacility?->name ?? 'BDRS Rumah Sakit' }}</strong> ke UDD PMI penyuplai.
                </p>
            </div>

            <a href="{{ route('transfers.index') }}" class="btn btn-dc-secondary">
                <i class="bi bi-arrow-left"></i>
                Kembali ke Daftar SPD
            </a>
        </div>

        @if ($errors->any())
            <div class="dc-card p-3 mb-4 border-danger-subtle bg-danger-subtle text-danger-emphasis" role="alert">
                <div class="fw-semibold small mb-1">
                    <i class="bi bi-exclamation-circle-fill me-1"></i>Periksa kembali rincian Surat Permintaan Darah:
                </div>
                <ul class="mb-0 ps-3 small">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('transfers.store') }}" method="POST" id="spdForm" novalidate>
            @csrf

            <div class="row g-4 g-xl-5 align-items-start">
                <div class="col-lg-8">
                    <!-- Section 1: Tujuan UDD & Urgensi -->
                    <div class="dc-card p-4 p-md-5 mb-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div>
                                <div class="dc-eyebrow">Bagian 01</div>
                                <h2 class="dc-title-2 mb-0 mt-1">Tujuan UDD &amp; Jadwal Kebutuhan</h2>
                            </div>
                            <i class="bi bi-building-fill-check text-danger fs-3"></i>
                        </div>

                        <div class="row g-3">
                            <div class="col-12">
                                <label for="target_udd_facility_id" class="form-label">Gedung UDD PMI Penyuplai <span class="text-danger">*</span></label>
                                <select id="target_udd_facility_id" name="target_udd_facility_id" class="form-select @error('target_udd_facility_id') is-invalid @enderror" required>
                                    <option value="">Pilih UDD PMI tujuan pengiriman SPD...</option>
                                    @foreach ($uddFacilities as $udd)
                                        @php $stockCount = $uddStockSummary[$udd->id] ?? null; @endphp
                                        <option value="{{ $udd->id }}" @selected((int) old('target_udd_facility_id', $uddFacilities->first()?->id) === $udd->id)>
                                            {{ $udd->name }} ({{ $udd->region?->name }})
                                            @if ($stockCount !== null)
                                                — {{ $stockCount }} kantong tersedia
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                                @error('target_udd_facility_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="urgency_level" class="form-label">Prioritas Droping <span class="text-danger">*</span></label>
                                <select id="urgency_level" name="urgency_level" class="form-select" required>
                                    @foreach ($urgencyLevels as $urg)
                                        <option value="{{ $urg->value }}" @selected(old('urgency_level', 'urgent') === $urg->value)>{{ $urg->label() }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="needed_at" class="form-label">Target Waktu Kedatangan <span class="text-danger">*</span></label>
                                <input
                                    type="datetime-local"
                                    id="needed_at"
                                    name="needed_at"
                                    value="{{ old('needed_at', now()->addHours(6)->format('Y-m-d\TH:i')) }}"
                                    class="form-control dc-tabular @error('needed_at') is-invalid @enderror"
                                    required
                                >
                                @error('needed_at')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12">
                                <label for="clinical_purpose" class="form-label">Keperluan Klinis / Unit Layanan RS <span class="text-danger">*</span></label>
                                <input
                                    type="text"
                                    id="clinical_purpose"
                                    name="clinical_purpose"
                                    value="{{ old('clinical_purpose') }}"
                                    class="form-control @error('clinical_purpose') is-invalid @enderror"
                                    placeholder="Contoh: Restock Buffer BDRS untuk ICU & Jadwal Operasi Bedah Sentral"
                                    required
                                >
                                @error('clinical_purpose')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12">
                                <label for="request_notes" class="form-label">Instruksi Khusus Pengiriman / Coolbox <span class="text-muted fw-normal">(Opsional)</span></label>
                                <textarea
                                    id="request_notes"
                                    name="request_notes"
                                    rows="2"
                                    class="form-control"
                                    placeholder="Instruksi penerimaan loket BDRS, jam serah terima kurir, atau kebutuhan suhu khusus..."
                                >{{ old('request_notes') }}</textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Rincian Item Komponen Darah -->
                    <div class="dc-card p-4 p-md-5">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div>
                                <div class="dc-eyebrow">Bagian 02</div>
                                <h2 class="dc-title-2 mb-0 mt-1">Rincian Komponen &amp; Kuantitas Kantong</h2>
                            </div>
                            <button type="button" id="addItemRowBtn" class="btn btn-dc-secondary btn-sm">
                                <i class="bi bi-plus-circle"></i>
                                Tambah Baris Komponen
                            </button>
                        </div>

                        @php
                            $oldItems = old('items', [
                                ['blood_type' => 'O', 'rhesus' => '+', 'component_type' => 'PRC', 'quantity_requested' => 2, 'item_notes' => ''],
                            ]);
                        @endphp

                        <div id="spdItemsContainer" class="vstack gap-3">
                            @foreach ($oldItems as $idx => $item)
                                <div class="p-3 rounded-4 border bg-light js-spd-item-row">
                                    <div class="row g-2 align-items-end">
                                        <div class="col-6 col-md-2">
                                            <label class="form-label small mb-1">ABO</label>
                                            <select name="items[{{ $idx }}][blood_type]" class="form-select form-select-sm" required>
                                                @foreach ($bloodTypes as $bt)
                                                    <option value="{{ $bt->value }}" @selected(($item['blood_type'] ?? 'O') === $bt->value)>{{ $bt->value }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-6 col-md-2">
                                            <label class="form-label small mb-1">Rhesus</label>
                                            <select name="items[{{ $idx }}][rhesus]" class="form-select form-select-sm" required>
                                                @foreach ($rhesusTypes as $rh)
                                                    <option value="{{ $rh->value }}" @selected(($item['rhesus'] ?? '+') === $rh->value)>Rh {{ $rh->value }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <label class="form-label small mb-1">Komponen</label>
                                            <select name="items[{{ $idx }}][component_type]" class="form-select form-select-sm" required>
                                                @foreach ($components as $comp)
                                                    <option value="{{ $comp->value }}" @selected(($item['component_type'] ?? 'PRC') === $comp->value)>{{ $comp->value }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-4 col-md-2">
                                            <label class="form-label small mb-1">Jumlah</label>
                                            <input
                                                type="number"
                                                name="items[{{ $idx }}][quantity_requested]"
                                                value="{{ $item['quantity_requested'] ?? 1 }}"
                                                min="1"
                                                max="50"
                                                class="form-control form-control-sm dc-tabular js-qty-input"
                                                required
                                            >
                                        </div>
                                        <div class="col-10 col-md-2">
                                            <label class="form-label small mb-1">Catatan</label>
                                            <input
                                                type="text"
                                                name="items[{{ $idx }}][item_notes]"
                                                value="{{ $item['item_notes'] ?? '' }}"
                                                class="form-control form-control-sm"
                                                placeholder="Opsional"
                                            >
                                        </div>
                                        <div class="col-2 col-md-1 text-end">
                                            <button type="button" class="btn btn-dc-soft btn-sm js-remove-row" aria-label="Hapus baris">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- Right Sticky Summary -->
                <div class="col-lg-4">
                    <div class="dc-card p-4 position-sticky" style="top: 5.5rem;">
                        <div class="dc-eyebrow mb-1">Ringkasan Dokumen SPD</div>
                        <div class="fw-bold text-dark mb-3">{{ $hospitalFacility?->name ?? 'BDRS Rumah Sakit' }}</div>

                        <div class="vstack gap-2 small mb-4 dc-tabular">
                            <div class="d-flex justify-content-between">
                                <span class="text-secondary">Jumlah Baris Komponen</span>
                                <strong class="text-dark" id="summaryRowCount">1 Baris</strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-secondary">Total Kantong Diminta</span>
                                <strong class="text-danger fs-5" id="summaryTotalBags">2 Kantong</strong>
                            </div>
                        </div>

                        <div class="p-3 rounded-4 bg-light border mb-4 dc-caption">
                            <i class="bi bi-info-circle text-danger me-1"></i>
                            SPD dapat dibatalkan oleh petugas BDRS selama statusnya masih <strong>Menunggu Otorisasi UDD</strong>.
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-dc-primary btn-lg">
                                <i class="bi bi-send-check-fill"></i>
                                Kirim SPD Resmi ke UDD
                            </button>
                            <a href="{{ route('transfers.index') }}" class="btn btn-dc-secondary">Batal</a>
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
    const container = document.getElementById('spdItemsContainer');
    const addBtn = document.getElementById('addItemRowBtn');
    const rowCountEl = document.getElementById('summaryRowCount');
    const totalBagsEl = document.getElementById('summaryTotalBags');

    const updateTotals = () => {
        const rows = container?.querySelectorAll('.js-spd-item-row') || [];
        let total = 0;
        rows.forEach((row) => {
            const qty = parseInt(row.querySelector('.js-qty-input')?.value || '0', 10);
            if (!Number.isNaN(qty) && qty > 0) total += qty;
            const removeBtn = row.querySelector('.js-remove-row');
            if (removeBtn) removeBtn.disabled = rows.length <= 1;
        });
        if (rowCountEl) rowCountEl.textContent = `${rows.length} Baris`;
        if (totalBagsEl) totalBagsEl.textContent = `${total} Kantong`;
    };

    const reindexRows = () => {
        const rows = container?.querySelectorAll('.js-spd-item-row') || [];
        rows.forEach((row, index) => {
            row.querySelectorAll('select, input').forEach((field) => {
                if (field.name) {
                    field.name = field.name.replace(/items\[\d+\]/, `items[${index}]`);
                }
            });
        });
        updateTotals();
    };

    addBtn?.addEventListener('click', () => {
        const firstRow = container?.querySelector('.js-spd-item-row');
        if (!firstRow) return;
        const clone = firstRow.cloneNode(true);
        const qtyInput = clone.querySelector('.js-qty-input');
        if (qtyInput) qtyInput.value = '1';
        const noteInput = clone.querySelector('input[type="text"]');
        if (noteInput) noteInput.value = '';
        container.appendChild(clone);
        reindexRows();
    });

    container?.addEventListener('click', (e) => {
        const btn = e.target.closest('.js-remove-row');
        if (!btn) return;
        const rows = container.querySelectorAll('.js-spd-item-row');
        if (rows.length <= 1) return;
        btn.closest('.js-spd-item-row')?.remove();
        reindexRows();
    });

    container?.addEventListener('input', (e) => {
        if (e.target.classList.contains('js-qty-input')) {
            updateTotals();
        }
    });

    updateTotals();
});
</script>
@endpush

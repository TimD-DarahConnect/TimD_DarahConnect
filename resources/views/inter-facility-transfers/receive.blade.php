@extends('layouts.app')

@section('title', 'Verifikasi Kedatangan BDRS ' . $transfer->spd_number)

@section('content')
<section class="py-4 py-lg-5">
    <div class="container" style="max-width: 64rem;">
        <!-- Header -->
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb mb-0 dc-caption">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('transfers.index') }}" class="text-decoration-none text-secondary">Transfer BDRS</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('transfers.show', $transfer) }}" class="text-decoration-none text-secondary dc-tabular">{{ $transfer->spd_number }}</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Verifikasi Kedatangan</li>
                    </ol>
                </nav>
                <div class="dc-eyebrow">Penerimaan Laboratorium BDRS Rumah Sakit</div>
                <h1 class="dc-title-1 mt-1 mb-0">Verifikasi Fisik Coolbox &amp; Tanda Terima Digital</h1>
            </div>

            <a href="{{ route('transfers.show', $transfer) }}" class="btn btn-dc-secondary">
                <i class="bi bi-arrow-left"></i>
                Kembali ke SPD
            </a>
        </div>

        <!-- UDD Dispatch Manifest Card -->
        <div class="dc-card p-4 mb-4 bg-light border-0">
            <div class="row g-3 small">
                <div class="col-md-3">
                    <div class="dc-caption">UDD Pengirim</div>
                    <div class="fw-bold text-dark">{{ $transfer->targetUddFacility?->name }}</div>
                    <div class="dc-caption">Petugas: {{ $transfer->authorizer?->name }}</div>
                </div>
                <div class="col-md-3">
                    <div class="dc-caption">Nomor Segel Coolbox</div>
                    <div class="fw-bold dc-tabular text-danger fs-6">{{ $transfer->coolbox_seal_number }}</div>
                    <div class="dc-caption">Cocokkan dengan segel fisik</div>
                </div>
                <div class="col-md-3">
                    <div class="dc-caption">Kurir / Ekspedisi Medis</div>
                    <div class="fw-semibold text-dark">{{ $transfer->courier_name }}</div>
                    <div class="dc-caption dc-tabular">Berangkat: {{ $transfer->dispatched_at?->translatedFormat('d M, H:i') }} WIB</div>
                </div>
                <div class="col-md-3">
                    <div class="dc-caption">Suhu Keberangkatan UDD</div>
                    <div class="fw-bold dc-tabular text-success fs-6">{{ number_format((float) $transfer->departure_temperature_c, 1) }} °C</div>
                    <div class="dc-caption">Total dikirim: <strong>{{ $transfer->total_bags_approved }} kantong</strong></div>
                </div>
            </div>
        </div>

        <!-- Arrival Verification Form -->
        <form action="{{ route('transfers.receive.store', $transfer) }}" method="POST" class="dc-card p-4 p-md-5">
            @csrf

            <!-- 1. Coolbox Seal & Arrival Temperature Check -->
            <div class="mb-4 pb-4 border-bottom">
                <div class="dc-eyebrow mb-3">1. Inspeksi Segel Coolbox &amp; Pengukuran Suhu Tiba</div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="seal_intact" class="form-label fw-semibold">Keutuhan Segel Coolbox ({{ $transfer->coolbox_seal_number }}) <span class="text-danger">*</span></label>
                        <select name="seal_intact" id="seal_intact" class="form-select @error('seal_intact') is-invalid @enderror" required>
                            <option value="1" @selected(old('seal_intact', '1') == '1')>Segel Utuh &amp; Nomor Cocok (Aman)</option>
                            <option value="0" @selected(old('seal_intact') === '0')>Segel Rusak / Terbuka / Tidak Cocok (Excursion)</option>
                        </select>
                        @error('seal_intact')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="arrival_temperature_c" class="form-label fw-semibold">Suhu Tiba di Lab BDRS (°C) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input
                                type="number"
                                step="0.1"
                                name="arrival_temperature_c"
                                id="arrival_temperature_c"
                                value="{{ old('arrival_temperature_c', number_format((float) $transfer->departure_temperature_c, 1)) }}"
                                class="form-control dc-tabular @error('arrival_temperature_c') is-invalid @enderror"
                                required
                            >
                            <span class="input-group-text">°C</span>
                            @error('arrival_temperature_c')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="dc-caption mt-1">Jika suhu tiba melewati ambang aman komponen atau segel rusak, sistem otomatis mencatat tanda <strong>Cold-Chain Excursion</strong>.</div>
                    </div>
                </div>
            </div>

            <!-- 2. Per-Item Physical Bag Reconciliation -->
            <div class="mb-4 pb-4 border-bottom">
                <div class="dc-eyebrow mb-1">2. Rekonsiliasi Fisik Kantong Diterima Layak vs Ditolak/Rusak</div>
                <p class="dc-caption mb-3">
                    Jumlah <strong>Diterima Layak + Ditolak/Rusak</strong> wajib tepat sama dengan jumlah kantong yang dikirim oleh UDD.
                </p>

                <div class="table-responsive">
                    <table class="table align-middle small mb-0">
                        <thead class="table-light text-secondary">
                            <tr>
                                <th>Gol. &amp; Komponen</th>
                                <th>Standar Suhu</th>
                                <th>Barcode Dikirim UDD</th>
                                <th class="text-center">Dikirim</th>
                                <th style="width: 8rem;">Diterima Layak</th>
                                <th style="width: 8rem;">Ditolak / Rusak</th>
                            </tr>
                        </thead>
                        <tbody class="dc-tabular">
                            @foreach ($transfer->items as $item)
                                @if ($item->quantity_approved > 0)
                                    @php
                                        $okField = 'received_ok.' . $item->id;
                                        $rejField = 'rejected_damaged.' . $item->id;
                                        $okVal = old($okField, $item->quantity_approved);
                                        $rejVal = old($rejField, 0);
                                    @endphp
                                    <tr>
                                        <td>
                                            <span class="badge text-bg-danger me-1">{{ $item->blood_group_label }}</span>
                                            <strong>{{ $item->component_type->value }}</strong>
                                        </td>
                                        <td class="text-secondary">{{ $item->component_type->storageTempLabel() }}</td>
                                        <td>
                                            @if (! empty($item->assigned_barcodes))
                                                <div class="d-flex flex-wrap gap-1">
                                                    @foreach ($item->assigned_barcodes as $code)
                                                        <span class="badge bg-light text-dark border">{{ $code }}</span>
                                                    @endforeach
                                                </div>
                                            @else
                                                <span class="text-secondary">—</span>
                                            @endif
                                        </td>
                                        <td class="text-center fw-bold">{{ $item->quantity_approved }}</td>
                                        <td>
                                            <input
                                                type="number"
                                                name="received_ok[{{ $item->id }}]"
                                                min="0"
                                                max="{{ $item->quantity_approved }}"
                                                value="{{ $okVal }}"
                                                data-approved="{{ $item->quantity_approved }}"
                                                data-pair="rej_{{ $item->id }}"
                                                class="form-control form-control-sm text-center dc-tabular ok-qty-input @error($okField) is-invalid @enderror"
                                                required
                                            >
                                            @error($okField)
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </td>
                                        <td>
                                            <input
                                                type="number"
                                                id="rej_{{ $item->id }}"
                                                name="rejected_damaged[{{ $item->id }}]"
                                                min="0"
                                                max="{{ $item->quantity_approved }}"
                                                value="{{ $rejVal }}"
                                                class="form-control form-control-sm text-center dc-tabular @error($rejField) is-invalid @enderror"
                                                required
                                            >
                                            @error($rejField)
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 3. Digital Receipt Notes -->
            <div class="mb-4">
                <label for="receipt_notes" class="form-label fw-semibold">Berita Acara / Catatan Penerimaan BDRS</label>
                <textarea
                    name="receipt_notes"
                    id="receipt_notes"
                    rows="3"
                    class="form-control @error('receipt_notes') is-invalid @enderror"
                    placeholder="Contoh: Coolbox diterima pukul 14:30 WIB, es gel masih dingin, seluruh kantong utuh tanpa hemolisis dan langsung dimasukkan ke kulkas BDRS."
                >{{ old('receipt_notes') }}</textarea>
                @error('receipt_notes')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('transfers.show', $transfer) }}" class="btn btn-dc-secondary">Batal</a>
                <button type="submit" class="btn btn-dc-primary">
                    <i class="bi bi-patch-check-fill"></i>
                    Konfirmasi &amp; Terbitkan Tanda Terima Digital
                </button>
            </div>
        </form>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.ok-qty-input').forEach(function (input) {
        input.addEventListener('input', function () {
            const approved = parseInt(input.getAttribute('data-approved') || '0', 10);
            const ok = Math.max(0, Math.min(approved, parseInt(input.value || '0', 10)));
            const pairId = input.getAttribute('data-pair');
            const pairInput = pairId ? document.getElementById(pairId) : null;
            if (pairInput) {
                pairInput.value = String(Math.max(0, approved - ok));
            }
        });
    });
});
</script>
@endpush

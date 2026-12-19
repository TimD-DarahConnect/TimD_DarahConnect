@extends('layouts.app')

@section('title', 'Dokumen SPD ' . $transfer->spd_number)

@section('content')
<section class="py-4 py-lg-5">
    <div class="container" style="max-width: 64rem;">
        <!-- Header -->
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb mb-0 dc-caption">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('transfers.index') }}" class="text-decoration-none text-secondary">Transfer BDRS</a></li>
                        <li class="breadcrumb-item active dc-tabular" aria-current="page">{{ $transfer->spd_number }}</li>
                    </ol>
                </nav>
                <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                    <span class="dc-pill {{ $transfer->status->pillClass() }}">
                        <i class="bi {{ $transfer->status->icon() }}"></i>
                        {{ $transfer->status->label() }}
                    </span>
                    <span class="dc-pill {{ $transfer->urgency_level->pillClass() }}">
                        {{ $transfer->urgency_level->label() }}
                    </span>
                </div>
                <h1 class="dc-title-1 dc-tabular mt-1 mb-0">{{ $transfer->spd_number }}</h1>
            </div>

            <div class="d-flex flex-wrap gap-2">
                @if ($canDispatch && Route::has('transfers.dispatch.create'))
                    <a href="{{ route('transfers.dispatch.create', $transfer) }}" class="btn btn-dc-primary">
                        <i class="bi bi-truck"></i>
                        Otorisasi &amp; Kirim Coolbox
                    </a>
                @endif

                @if ($canReceive && Route::has('transfers.receive.create'))
                    <a href="{{ route('transfers.receive.create', $transfer) }}" class="btn btn-dc-primary">
                        <i class="bi bi-box-seam-fill"></i>
                        Verifikasi Kedatangan BDRS
                    </a>
                @endif

                @if ($canCancel)
                    <button type="button" class="btn btn-dc-soft" data-dc-open-sheet="cancelSpdSheet">
                        <i class="bi bi-slash-circle"></i>
                        Batalkan SPD
                    </button>
                @endif

                <a href="{{ route('transfers.index') }}" class="btn btn-dc-secondary">
                    <i class="bi bi-arrow-left"></i>
                    Kembali
                </a>
            </div>
        </div>

        @if ($transfer->status === \App\Enums\TransferRequestStatus::RECEIVED)
            <div class="dc-card p-4 mb-4 {{ $transfer->cold_chain_excursion ? 'border-warning border-opacity-50 bg-warning-subtle bg-opacity-25' : 'border-success border-opacity-50 bg-success-subtle bg-opacity-25' }}">
                <div class="d-flex align-items-start gap-3">
                    <i class="bi {{ $transfer->cold_chain_excursion ? 'bi-exclamation-triangle-fill text-warning-emphasis' : 'bi-patch-check-fill text-success' }} fs-4"></i>
                    <div>
                        <div class="dc-eyebrow {{ $transfer->cold_chain_excursion ? 'text-warning-emphasis' : 'text-success-emphasis' }}">
                            {{ $transfer->cold_chain_excursion ? 'Tanda Terima Digital — Peringatan Cold-Chain Excursion' : 'Tanda Terima Digital BDRS — Rantai Dingin Valid' }}
                        </div>
                        <p class="mb-1 small fw-medium text-dark mt-1">{{ $transfer->receipt_notes }}</p>
                        <div class="dc-caption dc-tabular">
                            Segel: <strong>{{ $transfer->seal_intact ? 'Utuh' : 'Rusak / Tidak Cocok' }}</strong> &middot;
                            Suhu Tiba: <strong>{{ number_format((float) $transfer->arrival_temperature_c, 1) }} °C</strong> &middot;
                            Diterima oleh <strong>{{ $transfer->receiver?->name }}</strong> pada {{ $transfer->received_at?->translatedFormat('d M Y, H:i') }} WIB
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if ($transfer->status === \App\Enums\TransferRequestStatus::REJECTED && $transfer->authorization_notes)
            <div class="dc-card p-4 mb-4 border-danger border-opacity-25 bg-danger-subtle bg-opacity-25">
                <div class="d-flex align-items-start gap-3">
                    <i class="bi bi-x-octagon-fill text-danger fs-4"></i>
                    <div>
                        <div class="dc-eyebrow">SPD Ditolak oleh Logistik UDD</div>
                        <p class="mb-1 small fw-medium text-dark mt-1">Alasan: {{ $transfer->authorization_notes }}</p>
                        @if ($transfer->authorized_at)
                            <div class="dc-caption dc-tabular">Diputuskan pada {{ $transfer->authorized_at->translatedFormat('d M Y, H:i') }} WIB oleh {{ $transfer->authorizer?->name }}</div>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        @if ($transfer->cancellation_reason)
            <div class="dc-card p-4 mb-4 border-danger border-opacity-25 bg-danger-subtle bg-opacity-25">
                <div class="d-flex align-items-start gap-3">
                    <i class="bi bi-slash-circle-fill text-danger fs-4"></i>
                    <div>
                        <div class="dc-eyebrow">SPD Telah Dibatalkan oleh BDRS</div>
                        <p class="mb-1 small fw-medium text-dark mt-1">Alasan: {{ $transfer->cancellation_reason }}</p>
                        @if ($transfer->cancelled_at)
                            <div class="dc-caption dc-tabular">Dibatalkan pada {{ $transfer->cancelled_at->translatedFormat('d M Y, H:i') }} WIB</div>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        <div class="row g-4 align-items-start">
            <div class="col-lg-8">
                <!-- Route & Parties Card -->
                <div class="dc-card p-4 p-md-5 mb-4">
                    <div class="row g-3 pb-4 mb-4 border-bottom">
                        <div class="col-md-6">
                            <div class="p-3 rounded-4 bg-light border h-100">
                                <div class="dc-eyebrow mb-1">Pemohon (BDRS Rumah Sakit)</div>
                                <div class="fw-bold text-dark">{{ $transfer->requestingFacility?->name }}</div>
                                <div class="dc-caption">{{ $transfer->requestingFacility?->address }}</div>
                                <div class="dc-caption mt-2">Petugas: <strong>{{ $transfer->requester?->name }}</strong></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 rounded-4 bg-light border h-100">
                                <div class="dc-eyebrow mb-1">Penyuplai (UDD PMI Tujuan)</div>
                                <div class="fw-bold text-dark">{{ $transfer->targetUddFacility?->name }}</div>
                                <div class="dc-caption">{{ $transfer->targetUddFacility?->address }}</div>
                                <div class="dc-caption mt-2">Target Tiba: <strong class="dc-tabular">{{ $transfer->needed_at->translatedFormat('d M Y, H:i') }} WIB</strong></div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <div class="dc-caption">Keperluan Klinis / Unit Layanan</div>
                        <div class="fw-semibold text-dark mt-1">{{ $transfer->clinical_purpose }}</div>
                        @if ($transfer->request_notes)
                            <div class="dc-caption mt-2">{{ $transfer->request_notes }}</div>
                        @endif
                    </div>

                    <div class="dc-eyebrow mb-3">Daftar Rincian Komponen Diminta ({{ $transfer->total_bags_requested }} Kantong)</div>
                    <div class="table-responsive">
                        <table class="table align-middle small mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Golongan</th>
                                    <th>Komponen</th>
                                    <th class="text-center">Diminta</th>
                                    <th class="text-center">Diotorisasi</th>
                                    <th class="text-center">Diterima Layak</th>
                                    <th>Catatan</th>
                                </tr>
                            </thead>
                            <tbody class="dc-tabular">
                                @foreach ($transfer->items as $item)
                                    <tr>
                                        <td><span class="badge text-bg-danger">{{ $item->blood_group_label }}</span></td>
                                        <td><strong>{{ $item->component_type->value }}</strong></td>
                                        <td class="text-center fw-bold">{{ $item->quantity_requested }}</td>
                                        <td class="text-center">{{ $item->quantity_approved }}</td>
                                        <td class="text-center text-success fw-semibold">
                                            {{ $item->quantity_received_ok }}
                                            @if ($item->quantity_rejected_damaged > 0)
                                                <div class="text-danger" style="font-size: 0.72rem;">({{ $item->quantity_rejected_damaged }} afkir/tolak)</div>
                                            @endif
                                        </td>
                                        <td class="text-secondary">
                                            @if (! empty($item->assigned_barcodes))
                                                <div class="d-flex flex-wrap gap-1 mb-1">
                                                    @foreach ($item->assigned_barcodes as $code)
                                                        <span class="badge bg-light text-dark border dc-tabular">{{ $code }}</span>
                                                    @endforeach
                                                </div>
                                            @endif
                                            {{ $item->item_notes ?: '—' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Right Column: Transfer Cold-Chain Audit Trail -->
            <div class="col-lg-4">
                <div class="dc-card p-4">
                    <div class="dc-eyebrow mb-3">Jejak Rantai Dingin Transfer</div>
                    <div class="vstack gap-3 small">
                        <div class="d-flex align-items-start gap-2">
                            <i class="bi bi-check-circle-fill text-success mt-1"></i>
                            <div>
                                <div class="fw-semibold text-dark">SPD Diajukan BDRS</div>
                                <div class="dc-caption dc-tabular">{{ $transfer->submitted_at->translatedFormat('d M Y, H:i') }} WIB</div>
                            </div>
                        </div>

                        <div class="d-flex align-items-start gap-2">
                            <i class="bi {{ $transfer->dispatched_at ? 'bi-check-circle-fill text-success' : 'bi-circle text-muted' }} mt-1"></i>
                            <div>
                                <div class="fw-semibold text-dark">Otorisasi &amp; Pengiriman Coolbox UDD</div>
                                @if ($transfer->dispatched_at)
                                    <div class="dc-caption dc-tabular">
                                        Segel: <strong>{{ $transfer->coolbox_seal_number }}</strong> &middot; Suhu Berangkat: <strong>{{ number_format($transfer->departure_temperature_c, 1) }} °C</strong>
                                    </div>
                                    <div class="dc-caption">
                                        Kurir: {{ $transfer->courier_name }} &middot; Petugas: {{ $transfer->authorizer?->name }}
                                    </div>
                                    <div class="dc-caption dc-tabular">{{ $transfer->dispatched_at->translatedFormat('d M Y, H:i') }} WIB</div>
                                @else
                                    <div class="dc-caption">Menunggu validasi stok &amp; segel coolbox logistik UDD.</div>
                                @endif
                            </div>
                        </div>

                        <div class="d-flex align-items-start gap-2">
                            <i class="bi {{ $transfer->received_at ? 'bi-check-circle-fill text-success' : 'bi-circle text-muted' }} mt-1"></i>
                            <div>
                                <div class="fw-semibold text-dark">Verifikasi Kedatangan BDRS RS</div>
                                @if ($transfer->received_at)
                                    <div class="dc-caption dc-tabular">
                                        Suhu Tiba: <strong>{{ number_format((float) $transfer->arrival_temperature_c, 1) }} °C</strong> &middot;
                                        Segel: <strong>{{ $transfer->seal_intact ? 'Utuh' : 'Rusak' }}</strong>
                                    </div>
                                    <div class="dc-caption">
                                        Status Suhu: <strong class="{{ $transfer->cold_chain_excursion ? 'text-danger' : 'text-success' }}">{{ $transfer->cold_chain_excursion ? 'Excursion (Deviasi)' : 'Aman Terjaga' }}</strong>
                                    </div>
                                    <div class="dc-caption dc-tabular">
                                        Penerima: {{ $transfer->receiver?->name }} &middot; {{ $transfer->received_at->translatedFormat('d M Y, H:i') }} WIB
                                    </div>
                                @else
                                    <div class="dc-caption">Belum diterima di laboratorium BDRS.</div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

@if ($canCancel)
    <div class="dc-sheet-backdrop" data-dc-sheet-backdrop="cancelSpdSheet"></div>
    <aside class="dc-sheet-panel" data-dc-sheet="cancelSpdSheet" aria-hidden="true" aria-labelledby="cancelSpdSheetTitle">
        <div class="dc-sheet-handle-area"><span class="dc-sheet-handle"></span></div>
        <form method="POST" action="{{ route('transfers.cancel', $transfer) }}" class="p-4 pt-2 overflow-auto">
            @csrf
            @method('PATCH')
            <div class="dc-eyebrow text-danger">Pembatalan Sebelum Diproses UDD</div>
            <h2 id="cancelSpdSheetTitle" class="dc-title-3 mt-1 mb-2">Batalkan {{ $transfer->spd_number }}?</h2>
            <p class="dc-caption mb-3">
                Pembatalan hanya diizinkan sebelum logistik UDD mengotorisasi pengeluaran stok dan menyegel coolbox pengiriman.
            </p>
            <div class="mb-3">
                <label for="cancellation_reason" class="form-label">Alasan Resmi Pembatalan <span class="text-danger">*</span></label>
                <textarea
                    id="cancellation_reason"
                    name="cancellation_reason"
                    rows="3"
                    minlength="10"
                    maxlength="500"
                    class="form-control @error('cancellation_reason') is-invalid @enderror"
                    placeholder="Jelaskan alasan pembatalan SPD (minimal 10 karakter)..."
                    required
                >{{ old('cancellation_reason') }}</textarea>
                @error('cancellation_reason')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-dc-secondary flex-grow-1" data-dc-close-sheet="cancelSpdSheet">Kembali</button>
                <button type="submit" class="btn btn-dc-primary flex-grow-1">Ya, Batalkan SPD</button>
            </div>
        </form>
    </aside>
@endif
@endsection

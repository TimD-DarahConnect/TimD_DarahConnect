@extends('layouts.app')

@section('title', 'Otorisasi & Pengiriman Coolbox ' . $transfer->spd_number)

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
                        <li class="breadcrumb-item active" aria-current="page">Otorisasi &amp; Coolbox</li>
                    </ol>
                </nav>
                <div class="dc-eyebrow">Logistik &amp; Rantai Dingin UDD PMI</div>
                <h1 class="dc-title-1 mt-1 mb-0">Otorisasi Stok &amp; Pengiriman Coolbox</h1>
            </div>

            <a href="{{ route('transfers.show', $transfer) }}" class="btn btn-dc-secondary">
                <i class="bi bi-arrow-left"></i>
                Kembali ke SPD
            </a>
        </div>

        <!-- SPD Overview Strip -->
        <div class="dc-card p-4 mb-4">
            <div class="row g-3 small">
                <div class="col-md-4">
                    <div class="dc-caption">Nomor SPD &amp; Urgensi</div>
                    <div class="fw-bold dc-tabular text-dark fs-6">{{ $transfer->spd_number }}</div>
                    <span class="dc-pill {{ $transfer->urgency_level->pillClass() }} mt-1">{{ $transfer->urgency_level->label() }}</span>
                </div>
                <div class="col-md-4">
                    <div class="dc-caption">BDRS Rumah Sakit Pemohon</div>
                    <div class="fw-semibold text-dark">{{ $transfer->requestingFacility?->name }}</div>
                    <div class="dc-caption">Target Tiba: <strong class="dc-tabular">{{ $transfer->needed_at->translatedFormat('d M Y, H:i') }} WIB</strong></div>
                </div>
                <div class="col-md-4">
                    <div class="dc-caption">Keperluan Klinis</div>
                    <div class="fw-semibold text-dark">{{ $transfer->clinical_purpose }}</div>
                    @if ($transfer->request_notes)
                        <div class="dc-caption text-danger">{{ $transfer->request_notes }}</div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Primary Form: Authorize FEFO Stock & Dispatch Coolbox -->
        <form action="{{ route('transfers.dispatch.store', $transfer) }}" method="POST" class="dc-card p-4 p-md-5 mb-4">
            @csrf

            <div class="mb-4 pb-4 border-bottom">
                <div class="dc-eyebrow mb-1">1. Validasi Ketersediaan Stok FEFO &amp; Kuantitas Otorisasi</div>
                <p class="dc-caption mb-3">
                    Sistem otomatis memilih kantong dengan tanggal kedaluwarsa paling dekat (<strong>FEFO</strong>) dari kulkas {{ $transfer->targetUddFacility?->name }}.
                </p>

                @error('approved_quantities')
                    <div class="alert alert-danger small py-2">{{ $message }}</div>
                @enderror

                <div class="table-responsive">
                    <table class="table align-middle small mb-0">
                        <thead class="table-light text-secondary">
                            <tr>
                                <th>Gol. &amp; Komponen</th>
                                <th>Rentang Rantai Dingin</th>
                                <th class="text-center">Diminta</th>
                                <th class="text-center">Stok Tersedia</th>
                                <th>Kandidat Barcode FEFO</th>
                                <th style="width: 8.5rem;">Diotorisasi</th>
                            </tr>
                        </thead>
                        <tbody class="dc-tabular">
                            @foreach ($transfer->items as $item)
                                @php
                                    $meta = $stockAssessment[$item->id] ?? [
                                        'available_count' => 0,
                                        'suggested_approved' => 0,
                                        'is_sufficient' => false,
                                        'candidate_barcodes' => [],
                                        'temp_label' => '-',
                                    ];
                                    $inputName = 'approved_quantities.' . $item->id;
                                    $oldVal = old($inputName, $meta['suggested_approved']);
                                @endphp
                                <tr>
                                    <td>
                                        <span class="badge text-bg-danger me-1">{{ $item->blood_group_label }}</span>
                                        <strong>{{ $item->component_type->value }}</strong>
                                    </td>
                                    <td class="text-secondary">{{ $meta['temp_label'] }}</td>
                                    <td class="text-center fw-bold">{{ $item->quantity_requested }}</td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill {{ $meta['is_sufficient'] ? 'bg-success-subtle text-success-emphasis' : ($meta['available_count'] > 0 ? 'bg-warning-subtle text-warning-emphasis' : 'bg-danger-subtle text-danger-emphasis') }}">
                                            {{ $meta['available_count'] }} kantong
                                        </span>
                                    </td>
                                    <td>
                                        @if (! empty($meta['candidate_barcodes']))
                                            <div class="d-flex flex-wrap gap-1">
                                                @foreach ($meta['candidate_barcodes'] as $barcode)
                                                    <span class="badge bg-light text-dark border dc-tabular">{{ $barcode }}</span>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-danger">Stok kosong di kulkas</span>
                                        @endif
                                    </td>
                                    <td>
                                        <input
                                            type="number"
                                            name="approved_quantities[{{ $item->id }}]"
                                            min="0"
                                            max="{{ min($item->quantity_requested, $meta['available_count']) }}"
                                            value="{{ $oldVal }}"
                                            class="form-control form-control-sm text-center dc-tabular @error($inputName) is-invalid @enderror"
                                            required
                                        >
                                        @error($inputName)
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 2. Coolbox Seal, Expedition Courier & Departure Temperature -->
            <div class="mb-4">
                <div class="dc-eyebrow mb-3">2. Pencatatan Segel Coolbox, Ekspedisi &amp; Suhu Keberangkatan</div>
                <div class="row g-3">
                    <div class="col-md-5">
                        <label for="coolbox_seal_number" class="form-label fw-semibold">Nomor Segel Fisik Coolbox <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="bi bi-lock-fill text-danger"></i></span>
                            <input
                                type="text"
                                name="coolbox_seal_number"
                                id="coolbox_seal_number"
                                value="{{ old('coolbox_seal_number', $suggestedSealNumber) }}"
                                class="form-control dc-tabular text-uppercase @error('coolbox_seal_number') is-invalid @enderror"
                                placeholder="SEAL-261212-XXXX"
                                required
                            >
                            @error('coolbox_seal_number')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label for="courier_name" class="form-label fw-semibold">Petugas Pengantar / Kurir Medis <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            name="courier_name"
                            id="courier_name"
                            value="{{ old('courier_name') }}"
                            class="form-control @error('courier_name') is-invalid @enderror"
                            placeholder="Nama kurir / sopir ambulans darah"
                            required
                        >
                        @error('courier_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-3">
                        <label for="departure_temperature_c" class="form-label fw-semibold">Suhu Berangkat (°C) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input
                                type="number"
                                step="0.1"
                                name="departure_temperature_c"
                                id="departure_temperature_c"
                                value="{{ old('departure_temperature_c', number_format($suggestedTemp, 1)) }}"
                                class="form-control dc-tabular @error('departure_temperature_c') is-invalid @enderror"
                                required
                            >
                            <span class="input-group-text">°C</span>
                            @error('departure_temperature_c')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-12">
                        <label for="authorization_notes" class="form-label fw-semibold">Catatan Logistik / Instruksi Perjalanan Coolbox</label>
                        <textarea
                            name="authorization_notes"
                            id="authorization_notes"
                            rows="2"
                            class="form-control @error('authorization_notes') is-invalid @enderror"
                            placeholder="Contoh: Coolbox dilengkapi gel pack terkalibrasi dan data logger suhu digital; estimasi tiba 45 menit."
                        >{{ old('authorization_notes') }}</textarea>
                        @error('authorization_notes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="p-3 rounded-4 bg-info-subtle bg-opacity-50 border border-info-subtle small text-info-emphasis mb-4 d-flex align-items-start gap-2">
                <i class="bi bi-thermometer-snow fs-5 mt-1"></i>
                <div>
                    <strong>Validasi Otomatis Rantai Dingin &amp; Saldo Stok:</strong> Pengiriman akan ditolak otomatis jika suhu keberangkatan di luar batas aman komponen. Saat disimpan, kantong FEFO yang dialokasikan langsung berubah status menjadi <strong>Telah Dikeluarkan</strong> dan tercatat ke <strong>Buku Mutasi Transfer</strong>.
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('transfers.show', $transfer) }}" class="btn btn-dc-secondary">Batal</a>
                <button type="submit" class="btn btn-dc-primary">
                    <i class="bi bi-truck"></i>
                    Otorisasi Stok &amp; Kirim Coolbox
                </button>
            </div>
        </form>

        <!-- Secondary Form: Reject SPD if stock cannot fulfill -->
        <div class="dc-card p-4 border-danger border-opacity-25">
            <div class="dc-eyebrow text-danger mb-1">Opsi Penolakan Resmi</div>
            <h2 class="dc-title-3 mb-2">Stok Tidak Mencukupi? Tolak SPD Secara Resmi</h2>
            <p class="dc-caption mb-3">
                Gunakan formulir ini jika UDD sama sekali tidak memiliki stok yang diminta agar BDRS RS dapat segera mengalihkan permintaan ke UDD PMI lain.
            </p>
            <form action="{{ route('transfers.dispatch.reject', $transfer) }}" method="POST" class="d-flex flex-column flex-md-row gap-2">
                @csrf
                @method('PATCH')
                <input
                    type="text"
                    name="authorization_notes"
                    minlength="10"
                    maxlength="1000"
                    class="form-control form-control-sm"
                    placeholder="Tulis alasan resmi penolakan stok (min. 10 karakter)..."
                    required
                >
                <button type="submit" class="btn btn-outline-danger btn-sm flex-shrink-0">
                    <i class="bi bi-x-octagon-fill"></i>
                    Tolak SPD Ini
                </button>
            </form>
        </div>
    </div>
</section>
@endsection

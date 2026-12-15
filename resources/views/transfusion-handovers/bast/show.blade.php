@extends('layouts.app')

@section('title', 'Dokumen BAST Digital ' . $bast->bast_number)

@section('content')
<section class="py-4 py-lg-5">
    <div class="container" style="max-width: 64rem;">
        <!-- Header & Actions -->
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb mb-0 dc-caption">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('handovers.bast.index') }}" class="text-decoration-none text-secondary">BAST Digital</a></li>
                        <li class="breadcrumb-item active dc-tabular" aria-current="page">{{ $bast->bast_number }}</li>
                    </ol>
                </nav>
                <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                    <span class="dc-pill {{ $bast->status->pillClass() }}">
                        <i class="bi {{ $bast->status->icon() }}"></i>
                        {{ $bast->status->label() }}
                    </span>
                    <span class="dc-caption dc-tabular">Verifikasi: <strong>{{ $bast->short_verification_code }}</strong></span>
                </div>
                <h1 class="dc-title-1 dc-tabular mt-1 mb-0">{{ $bast->bast_number }}</h1>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('handovers.bast.pdf', $bast) }}" class="btn btn-dc-primary">
                    <i class="bi bi-file-earmark-pdf-fill"></i>
                    Unduh BAST Resmi (PDF)
                </a>
                <a href="{{ route('handovers.bast.index') }}" class="btn btn-dc-secondary">
                    <i class="bi bi-arrow-left"></i>
                    Daftar BAST
                </a>
            </div>
        </div>

        <!-- Recipient Counter-Signature Action Card (when still awaiting signature) -->
        @if ($canConfirmSignature)
            <div class="dc-card p-4 mb-4 border-warning border-opacity-50 bg-warning-subtle bg-opacity-25">
                <div class="d-flex align-items-start gap-3">
                    <i class="bi bi-pen-fill text-warning-emphasis fs-4"></i>
                    <div class="flex-grow-1">
                        <div class="dc-eyebrow text-warning-emphasis">Menunggu Tanda Tangan Digital Penerima</div>
                        <p class="small text-dark mt-1 mb-3">
                            Konfirmasi penerimaan fisik kantong darah <strong class="dc-tabular">{{ $bast->bloodUnit?->bag_barcode }}</strong> untuk melengkapi keabsahan hukum Berita Acara Serah Terima ini.
                        </p>
                        <form action="{{ route('handovers.bast.confirm', $bast) }}" method="POST" class="vstack gap-2">
                            @csrf
                            <div class="form-check">
                                <input class="form-check-input @error('confirm_receipt') is-invalid @enderror" type="checkbox" value="1" id="confirm_receipt" name="confirm_receipt" required>
                                <label class="form-check-label small fw-semibold text-dark" for="confirm_receipt">
                                    Saya menyatakan telah menerima kantong darah dalam kondisi utuh, dingin, dan identitas sesuai dengan pasien {{ $bast->bloodRequest?->patient_name }}.
                                </label>
                                @error('confirm_receipt')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="d-flex flex-column flex-sm-row gap-2 mt-1">
                                <input type="text" name="confirmation_notes" class="form-control form-control-sm" placeholder="Catatan penerimaan (opsional)...">
                                <button type="submit" class="btn btn-dc-primary btn-sm flex-shrink-0">
                                    <i class="bi bi-patch-check-fill"></i>
                                    Tanda Tangani &amp; Sahkan BAST
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif

        <div class="row g-4 align-items-start">
            <!-- Left: Official Digital BAST Body -->
            <div class="col-lg-8">
                <div class="dc-card p-4 p-md-5 mb-4">
                    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 pb-4 mb-4 border-bottom">
                        <div>
                            <div class="dc-eyebrow">Berita Acara Serah Terima Kantong Darah</div>
                            <h2 class="dc-title-2 mb-0 mt-1">{{ $bast->facility?->name }}</h2>
                            <div class="dc-caption">Diterbitkan: {{ $bast->staff_signed_at->translatedFormat('d M Y, H:i') }} WIB</div>
                        </div>
                        <span class="dc-blood-badge" style="width: 3.6rem; height: 3.6rem; font-size: 1.3rem;">
                            {{ $bast->bloodUnit?->blood_group_label ?: '--' }}
                        </span>
                    </div>

                    <!-- Patient & Bag Comparison -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <div class="p-3 rounded-4 bg-light border h-100 small">
                                <div class="dc-eyebrow mb-2">Data Pasien &amp; Permohonan</div>
                                <div class="fw-bold text-dark fs-6">{{ $bast->bloodRequest?->patient_name }}</div>
                                <div class="dc-caption dc-tabular mt-1">Kode Permohonan: <strong>{{ $bast->bloodRequest?->request_code }}</strong></div>
                                <div class="dc-caption">Golongan &amp; Komponen: <strong>{{ $bast->bloodRequest?->blood_group_label }} &middot; {{ $bast->bloodRequest?->component_type?->value }}</strong></div>
                                <div class="dc-caption">Sampel Crossmatch: <strong class="dc-tabular">{{ $bast->crossmatchTest?->patient_sample_code }}</strong></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 rounded-4 bg-light border h-100 small">
                                <div class="dc-eyebrow mb-2">Kantong Darah Diserahkan</div>
                                <div class="fw-bold text-dark fs-6 dc-tabular">{{ $bast->bloodUnit?->bag_barcode }}</div>
                                <div class="dc-caption dc-tabular mt-1">
                                    {{ $bast->bloodUnit?->component_type?->label() }} &middot; <strong>{{ $bast->bloodUnit?->volume_ml }} ml</strong>
                                </div>
                                <div class="dc-caption dc-tabular">Crossmatch: <strong class="text-success">{{ $bast->crossmatchTest?->crossmatch_code }} (Kompatibel)</strong></div>
                                <div class="dc-caption dc-tabular">
                                    Suhu Serah: <strong class="{{ $bast->is_temperature_compliant ? 'text-success' : 'text-danger' }}">{{ number_format($bast->handover_temperature_c, 1) }} °C</strong>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Dual Digital Signature Blocks -->
                    <div class="dc-eyebrow mb-3">Pengesahan Tanda Tangan Digital</div>
                    <div class="row g-3 small">
                        <div class="col-md-6">
                            <div class="p-3 rounded-4 border bg-white h-100">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="dc-caption text-uppercase fw-semibold">Pihak Penyerah (Faskes)</span>
                                    <span class="badge rounded-pill bg-success-subtle text-success-emphasis">Tertandatangani</span>
                                </div>
                                <div class="fw-bold text-dark">{{ $bast->staff?->name }}</div>
                                <div class="dc-caption">{{ $bast->facility?->name }}</div>
                                <div class="dc-caption dc-tabular mt-2 pt-2 border-top">
                                    <i class="bi bi-clock me-1"></i>{{ $bast->staff_signed_at->translatedFormat('d M Y, H:i:s') }} WIB
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 rounded-4 border bg-white h-100">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="dc-caption text-uppercase fw-semibold">Pihak Penerima</span>
                                    @if ($bast->isSignedCompleted())
                                        <span class="badge rounded-pill bg-success-subtle text-success-emphasis">Tertandatangani</span>
                                    @else
                                        <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis">Menunggu</span>
                                    @endif
                                </div>
                                <div class="fw-bold text-dark">{{ $bast->recipient_name }}</div>
                                <div class="dc-caption">
                                    {{ $bast->recipient_relationship }}
                                    @if ($bast->recipient_id_number)
                                        &middot; ID {{ $bast->recipient_id_number }}
                                    @endif
                                </div>
                                <div class="dc-caption dc-tabular mt-2 pt-2 border-top">
                                    @if ($bast->recipient_signed_at)
                                        <i class="bi bi-patch-check-fill text-success me-1"></i>{{ $bast->recipient_signed_at->translatedFormat('d M Y, H:i:s') }} WIB
                                    @else
                                        <i class="bi bi-hourglass-split text-warning me-1"></i>Belum dikonfirmasi secara digital
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    @if ($bast->handover_notes)
                        <div class="p-3 rounded-4 bg-light border mt-4">
                            <div class="dc-caption fw-semibold text-dark mb-1">Catatan Serah Terima:</div>
                            <div class="small text-secondary" style="white-space: pre-line;">{{ $bast->handover_notes }}</div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Right: QR Authenticity Seal -->
            <div class="col-lg-4">
                <div class="dc-card p-4 text-center mb-4">
                    <div class="dc-eyebrow mb-2">Stempel QR Verifikasi Keabsahan</div>
                    <div class="d-inline-block p-3 rounded-4 bg-white border my-2">
                        {!! $qrSvg !!}
                    </div>
                    <div class="fw-bold dc-tabular small text-dark mt-2">{{ $bast->bast_number }}</div>
                    <div class="dc-caption dc-tabular">Hash: {{ $bast->short_verification_code }}</div>
                    <p class="dc-caption mt-2 mb-0">
                        Kode QR ini tersemat otomatis pada berkas PDF resmi sebagai bukti keaslian serah terima transfusi darah.
                    </p>
                </div>

                <div class="dc-card p-4 bg-light border-0 small">
                    <div class="dc-eyebrow mb-2">Checklist Keselamatan</div>
                    <ul class="mb-0 ps-3 text-secondary vstack gap-1">
                        <li>Hasil Uji Crossmatch: <strong class="text-success">Kompatibel</strong></li>
                        <li>Inspeksi Visual Kantong: <strong class="text-success">{{ $bast->bag_visual_ok ? 'Utuh & Layak' : 'Perlu Periksa' }}</strong></li>
                        <li>Suhu Serah Terima: <strong class="dc-tabular text-dark">{{ number_format($bast->handover_temperature_c, 1) }} °C</strong></li>
                        <li>Status Kantong Stok: <strong class="text-dark">{{ $bast->bloodUnit?->status?->label() }}</strong></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@extends('layouts.app')

@section('title', 'Berita Acara Serah Terima (BAST) Digital')

@section('content')
<section class="py-4 py-lg-5">
    <div class="container">
        <!-- Header -->
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb mb-0 dc-caption">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                        @if ($isStaff)
                            <li class="breadcrumb-item"><a href="{{ route('handovers.crossmatches.index') }}" class="text-decoration-none text-secondary">Uji Crossmatch</a></li>
                        @endif
                        <li class="breadcrumb-item active" aria-current="page">BAST Kantong Darah Digital</li>
                    </ol>
                </nav>
                <div class="dc-eyebrow">Serah Terima Transfusi Terverifikasi</div>
                <h1 class="dc-title-1 mt-1 mb-1">Berita Acara Serah Terima (BAST) Digital</h1>
                <p class="dc-caption mb-0">
                    Dokumen resmi serah terima kantong darah lolos uji silang serasi (<em>Crossmatch</em>) dengan tanda tangan digital dan verifikasi QR Code PDF.
                    @if ($facility)
                        <span class="fw-semibold text-dark">&middot; {{ $facility->name }}</span>
                    @endif
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                @if (Route::has('handovers.fulfillment.index'))
                    <a href="{{ route('handovers.fulfillment.index') }}" class="btn btn-dc-secondary">
                        <i class="bi bi-check2-all"></i>
                        Progres Pemenuhan
                    </a>
                @endif
                @if ($isStaff)
                    <a href="{{ route('handovers.crossmatches.index') }}" class="btn btn-dc-secondary">
                        <i class="bi bi-clipboard2-pulse"></i>
                        Uji Crossmatch
                    </a>
                    <a href="{{ route('handovers.bast.create') }}" class="btn btn-dc-primary">
                        <i class="bi bi-file-earmark-plus"></i>
                        Terbitkan BAST Baru
                    </a>
                @endif
            </div>
        </div>

        <!-- KPI Summary Row -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Total BAST Terbit</div>
                    <div class="dc-title-1 dc-tabular mt-1 mb-0">{{ $summary['total_bast'] }}</div>
                    <div class="dc-caption mt-1">Dokumen berita acara resmi</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Ditandatangani &amp; Sah</div>
                    <div class="dc-title-1 dc-tabular text-success mt-1 mb-0">{{ $summary['signed_completed'] }}</div>
                    <div class="dc-caption mt-1">Selesai dikonfirmasi penerima</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Menunggu Tanda Tangan</div>
                    <div class="dc-title-1 dc-tabular text-warning-emphasis mt-1 mb-0">{{ $summary['awaiting_signature'] }}</div>
                    <div class="dc-caption mt-1">Perlu konfirmasi keluarga/perawat</div>
                </div>
            </div>
            @if ($isStaff)
                <div class="col-6 col-lg-3">
                    <div class="dc-card p-3 p-md-4 h-100">
                        <div class="dc-caption">Crossmatch Siap BAST</div>
                        <div class="dc-title-1 dc-tabular text-primary mt-1 mb-0">{{ $summary['ready_crossmatches'] }}</div>
                        <div class="dc-caption mt-1">Kompatibel, belum terbit BAST</div>
                    </div>
                </div>
            @endif
        </div>

        <!-- Ready Compatible Crossmatch Queue (Staff Only) -->
        @if ($isStaff)
            <div class="dc-card p-4 mb-4">
                <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 mb-3">
                    <div>
                        <div class="dc-eyebrow">Antrean Siap Serah Terima</div>
                        <h2 class="dc-title-3 mb-0 mt-1">Hasil Crossmatch Kompatibel (Belum Terbit BAST)</h2>
                    </div>
                    <span class="dc-pill dc-pill-neutral dc-tabular">{{ $readyCrossmatches->count() }} kantong siap serah</span>
                </div>

                @if ($readyCrossmatches->isEmpty())
                    <div class="p-3 rounded-4 bg-light text-secondary small d-flex align-items-center gap-2">
                        <i class="bi bi-check2-circle text-success fs-5"></i>
                        <span>Seluruh uji crossmatch kompatibel sudah diterbitkan dokumen BAST-nya.</span>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light small text-secondary">
                                <tr>
                                    <th>Kode Crossmatch</th>
                                    <th>Pasien &amp; Permohonan</th>
                                    <th>Kantong Darah Donor</th>
                                    <th>Waktu Uji</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="small">
                                @foreach ($readyCrossmatches as $xm)
                                    <tr>
                                        <td class="fw-bold dc-tabular">
                                            <a href="{{ route('handovers.crossmatches.show', $xm) }}" class="text-decoration-none text-dark">
                                                {{ $xm->crossmatch_code }}
                                            </a>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-dark">{{ $xm->bloodRequest?->patient_name }}</div>
                                            <div class="dc-caption dc-tabular">{{ $xm->bloodRequest?->request_code }} &middot; {{ $xm->bloodRequest?->blood_group_label }} {{ $xm->bloodRequest?->component_type?->value }}</div>
                                        </td>
                                        <td>
                                            <div class="fw-semibold dc-tabular text-dark">{{ $xm->bloodUnit?->bag_barcode }}</div>
                                            <div class="dc-caption">{{ $xm->bloodUnit?->blood_group_label }} &middot; {{ $xm->bloodUnit?->volume_ml }} ml</div>
                                        </td>
                                        <td class="dc-tabular text-secondary">{{ $xm->tested_at->translatedFormat('d M, H:i') }} WIB</td>
                                        <td class="text-end">
                                            <a href="{{ route('handovers.bast.create', ['crossmatch_id' => $xm->id]) }}" class="btn btn-dc-primary btn-sm">
                                                <i class="bi bi-file-earmark-check"></i>
                                                Terbitkan BAST
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif

        <!-- Issued BAST Documents Table -->
        <div class="dc-card p-4">
            <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-3">
                <div>
                    <div class="dc-eyebrow">Arsip Berita Acara Resmi</div>
                    <h2 class="dc-title-3 mb-0 mt-1">Daftar Dokumen BAST Digital</h2>
                </div>

                <form action="{{ route('handovers.bast.index') }}" method="GET" class="d-flex flex-wrap gap-2">
                    <input
                        type="text"
                        name="q"
                        value="{{ $search }}"
                        class="form-control form-control-sm"
                        style="min-width: 15rem;"
                        placeholder="Cari nomor BAST, barcode, pasien..."
                    >
                    <select name="status" class="form-select form-select-sm" style="width: auto;">
                        <option value="all">Semua Status</option>
                        @foreach ($statuses as $st)
                            <option value="{{ $st->value }}" @selected($statusFilter === $st->value)>{{ $st->label() }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-dc-secondary btn-sm">
                        <i class="bi bi-funnel"></i> Filter
                    </button>
                    @if ($search !== '' || $statusFilter !== 'all')
                        <a href="{{ route('handovers.bast.index') }}" class="btn btn-dc-soft btn-sm">Reset</a>
                    @endif
                </form>
            </div>

            @if ($handovers->isEmpty())
                <div class="text-center py-5 text-secondary">
                    <i class="bi bi-file-earmark-pdf fs-1 d-block mb-2 opacity-50"></i>
                    <div class="fw-semibold text-dark">Belum ada dokumen BAST yang tercatat.</div>
                    <div class="dc-caption mt-1">Dokumen BAST akan tampil di sini setelah kantong darah lolos uji crossmatch diserahterimakan.</div>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light small text-secondary">
                            <tr>
                                <th>Nomor BAST &amp; Waktu</th>
                                <th>Pasien &amp; Kantong</th>
                                <th>Penerima</th>
                                <th>Suhu Serah</th>
                                <th>Status</th>
                                <th class="text-end">Dokumen</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @foreach ($handovers as $item)
                                <tr>
                                    <td>
                                        <div class="fw-bold dc-tabular text-dark">{{ $item->bast_number }}</div>
                                        <div class="dc-caption dc-tabular">{{ $item->staff_signed_at->translatedFormat('d M Y, H:i') }} WIB</div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $item->bloodRequest?->patient_name }}</div>
                                        <div class="dc-caption dc-tabular">
                                            {{ $item->bloodUnit?->bag_barcode }} ({{ $item->bloodUnit?->blood_group_label }} {{ $item->bloodUnit?->component_type?->value }})
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-medium text-dark">{{ $item->recipient_name }}</div>
                                        <div class="dc-caption">{{ $item->recipient_relationship }}</div>
                                    </td>
                                    <td class="dc-tabular fw-semibold {{ $item->is_temperature_compliant ? 'text-success' : 'text-danger' }}">
                                        {{ number_format($item->handover_temperature_c, 1) }} °C
                                    </td>
                                    <td>
                                        <span class="dc-pill {{ $item->status->pillClass() }}">
                                            <i class="bi {{ $item->status->icon() }}"></i>
                                            {{ $item->status->label() }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <a href="{{ route('handovers.bast.show', $item) }}" class="btn btn-dc-secondary btn-sm">
                                                Detail
                                            </a>
                                            <a href="{{ route('handovers.bast.pdf', $item) }}" class="btn btn-dc-soft btn-sm" title="Unduh BAST Resmi PDF">
                                                <i class="bi bi-file-earmark-pdf-fill text-danger"></i> PDF
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($handovers->hasPages())
                    <div class="mt-3 pt-3 border-top">
                        {{ $handovers->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</section>
@endsection

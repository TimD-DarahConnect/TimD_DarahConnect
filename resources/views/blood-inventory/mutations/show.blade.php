@extends('layouts.app')

@section('title', 'Bukti Mutasi ' . $mutation->mutation_code)

@push('styles')
<style>
    @media print {
        header.dc-navbar, footer, .dc-no-print {
            display: none !important;
        }
        .dc-card {
            box-shadow: none !important;
            border: 1px solid #cbd5e1 !important;
        }
    }
</style>
@endpush

@section('content')
<section class="py-4 py-lg-5">
    <div class="container" style="max-width: 60rem;">
        <!-- Header -->
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4 dc-no-print">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb mb-0 dc-caption">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('inventory.mutations.index') }}" class="text-decoration-none text-secondary">Buku Mutasi</a></li>
                        <li class="breadcrumb-item active dc-tabular" aria-current="page">{{ $mutation->mutation_code }}</li>
                    </ol>
                </nav>
                <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                    <span class="dc-pill {{ $mutation->mutation_type->pillClass() }}">
                        <i class="bi {{ $mutation->mutation_type->icon() }}"></i>
                        {{ $mutation->mutation_type->label() }}
                    </span>
                </div>
                <h1 class="dc-title-1 dc-tabular mt-1 mb-0">{{ $mutation->mutation_code }}</h1>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <button type="button" onclick="window.print()" class="btn btn-dc-secondary">
                    <i class="bi bi-printer"></i>
                    Cetak Bukti Mutasi
                </button>
                <a href="{{ route('inventory.mutations.index') }}" class="btn btn-dc-secondary">
                    <i class="bi bi-arrow-left"></i>
                    Buku Mutasi
                </a>
            </div>
        </div>

        <!-- Audit Receipt Card -->
        <div class="dc-card p-4 p-md-5">
            <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 pb-4 mb-4 border-bottom">
                <div class="d-flex align-items-center gap-3">
                    <span class="dc-blood-badge" style="width: 3.5rem; height: 3.5rem; font-size: 1.25rem;">
                        {{ $mutation->bloodUnit?->blood_group_label ?: '--' }}
                    </span>
                    <div>
                        <div class="dc-eyebrow">Kantong Darah Termutasi</div>
                        <div class="dc-title-2 dc-tabular mb-0 mt-1">
                            @if ($mutation->bloodUnit)
                                <a href="{{ route('inventory.units.show', $mutation->bloodUnit) }}" class="text-decoration-none text-dark">
                                    {{ $mutation->bloodUnit->bag_barcode }}
                                </a>
                            @endif
                        </div>
                        <div class="dc-caption">
                            {{ $mutation->bloodUnit?->component_type?->label() }} &middot;
                            <strong class="dc-tabular">{{ $mutation->bloodUnit?->volume_ml }} ml</strong>
                        </div>
                    </div>
                </div>

                <div class="text-sm-end">
                    <div class="dc-caption">Transisi Status Atomik</div>
                    <div class="d-inline-flex align-items-center gap-2 mt-1">
                        <span class="dc-pill {{ $mutation->previous_status->pillClass() }}">{{ $mutation->previous_status->label() }}</span>
                        <i class="bi bi-arrow-right text-danger fw-bold"></i>
                        <span class="dc-pill {{ $mutation->new_status->pillClass() }}">{{ $mutation->new_status->label() }}</span>
                    </div>
                </div>
            </div>

            <div class="row g-4 small">
                <div class="col-md-6">
                    <div class="dc-caption">Fasilitas UDD Asal</div>
                    <div class="fw-semibold text-dark mt-1">{{ $mutation->facility?->name }}</div>
                </div>
                <div class="col-md-6">
                    <div class="dc-caption">Waktu Transaksi Mutasi</div>
                    <div class="fw-semibold text-dark dc-tabular mt-1">{{ $mutation->mutated_at->translatedFormat('d M Y, H:i') }} WIB</div>
                </div>
                <div class="col-md-6">
                    <div class="dc-caption">Fasilitas Tujuan (RS / BDRS / UDD)</div>
                    <div class="fw-semibold text-dark mt-1">{{ $mutation->destinationFacility?->name ?? 'Internal / Tidak Berpindah Faskes' }}</div>
                </div>
                <div class="col-md-6">
                    <div class="dc-caption">Pasien / Penerima / Penanggung Jawab</div>
                    <div class="fw-semibold text-dark mt-1">{{ $mutation->recipient_name ?? '-' }}</div>
                </div>
                <div class="col-md-6">
                    <div class="dc-caption">Nomor Referensi Dokumen</div>
                    <div class="fw-semibold text-dark dc-tabular mt-1">{{ $mutation->reference_code ?? '-' }}</div>
                </div>
                <div class="col-md-6">
                    <div class="dc-caption">Suhu Kantong Saat Pengeluaran</div>
                    <div class="fw-semibold text-dark dc-tabular mt-1">
                        {{ $mutation->handover_temperature_c !== null ? number_format($mutation->handover_temperature_c, 1) . ' °C' : 'Tidak dicatat' }}
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="dc-caption">Petugas Logistik Pelaksana</div>
                    <div class="fw-semibold text-dark mt-1">{{ $mutation->performer?->name }}</div>
                </div>
                <div class="col-md-6">
                    <div class="dc-caption">Lokasi Kulkas Asal &amp; Ref. IMLTD</div>
                    <div class="fw-semibold text-dark dc-tabular mt-1">
                        {{ $mutation->bloodUnit?->storage_unit_code }} &middot; {{ $mutation->bloodUnit?->imltd_lab_ref }}
                    </div>
                </div>

                @if ($mutation->reason_notes)
                    <div class="col-12">
                        <div class="p-3 rounded-4 bg-light border">
                            <div class="dc-caption fw-semibold text-dark mb-1">Berita Acara / Catatan Mutasi:</div>
                            <div class="small text-secondary">{{ $mutation->reason_notes }}</div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection

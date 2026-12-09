@extends('layouts.app')

@section('title', 'Paspor Kantong ' . $unit->bag_barcode)

@section('content')
<section class="py-4 py-lg-5">
    <div class="container" style="max-width: 60rem;">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb mb-0 dc-caption">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('inventory.units.index') }}" class="text-decoration-none text-secondary">Inventori Stok</a></li>
                        <li class="breadcrumb-item active dc-tabular" aria-current="page">{{ $unit->bag_barcode }}</li>
                    </ol>
                </nav>
                <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                    <span class="dc-pill {{ $unit->status->pillClass() }}">
                        <i class="bi {{ $unit->status->icon() }}"></i>
                        {{ $unit->status->label() }}
                    </span>
                    <span class="badge rounded-pill text-bg-dark dc-tabular">{{ $unit->component_type->value }}</span>
                </div>
                <h1 class="dc-title-1 dc-tabular mt-1 mb-0">{{ $unit->bag_barcode }}</h1>
            </div>

            <div class="d-flex flex-wrap gap-2">
                @if ($unit->isAvailable() && Route::has('inventory.mutations.create'))
                    <a href="{{ route('inventory.mutations.create', ['unit_id' => $unit->id]) }}" class="btn btn-dc-primary">
                        <i class="bi bi-box-arrow-up-right"></i>
                        Catat Mutasi Keluar
                    </a>
                @endif
                <a href="{{ route('inventory.units.index') }}" class="btn btn-dc-secondary">
                    <i class="bi bi-arrow-left"></i>
                    Kembali ke Inventori
                </a>
            </div>
        </div>

        <div class="dc-card p-4 p-md-5">
            <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 pb-4 mb-4 border-bottom">
                <div class="d-flex align-items-center gap-3">
                    <span class="dc-blood-badge" style="width: 3.5rem; height: 3.5rem; font-size: 1.25rem;">
                        {{ $unit->blood_group_label }}
                    </span>
                    <div>
                        <div class="dc-eyebrow">Komponen &amp; Volume</div>
                        <div class="dc-title-2 mb-0 mt-1">{{ $unit->component_type->label() }}</div>
                        <div class="dc-caption dc-tabular">Volume: <strong>{{ $unit->volume_ml }} ml</strong> &middot; Lab IMLTD: <strong>{{ $unit->imltd_lab_ref }}</strong></div>
                    </div>
                </div>

                <div class="text-sm-end">
                    <div class="dc-caption">Sisa Masa Simpan (FEFO)</div>
                    <div class="dc-title-2 dc-tabular mb-0 {{ $unit->is_expired ? 'text-danger' : ($unit->is_near_expiry ? 'text-warning-emphasis' : 'text-success') }}">
                        @if ($unit->is_expired)
                            Kedaluwarsa
                        @else
                            {{ $unit->days_until_expiry }} Hari
                        @endif
                    </div>
                    <div class="dc-caption dc-tabular">Exp. {{ $unit->expires_at->translatedFormat('d M Y') }}</div>
                </div>
            </div>

            <div class="row g-4 small">
                <div class="col-md-6">
                    <div class="dc-caption">Fasilitas Penyimpanan UDD</div>
                    <div class="fw-semibold text-dark mt-1">{{ $unit->facility?->name }}</div>
                </div>
                <div class="col-md-6">
                    <div class="dc-caption">Lokasi Kulkas / Rak</div>
                    <div class="fw-semibold text-dark mt-1">{{ $unit->storage_unit_code }}</div>
                </div>
                <div class="col-md-6">
                    <div class="dc-caption">Audit Suhu Rantai Dingin</div>
                    <div class="fw-semibold dc-tabular mt-1 {{ $unit->is_temperature_compliant ? 'text-success' : 'text-danger' }}">
                        {{ number_format($unit->storage_temperature_c, 1) }} °C
                        ({{ $unit->is_temperature_compliant ? 'Sesuai Standar' : 'Deviasi Suhu' }})
                    </div>
                    <div class="dc-caption">Standar: {{ $unit->component_type->storageTempLabel() }}</div>
                </div>
                <div class="col-md-6">
                    <div class="dc-caption">Tanggal Sadap &amp; Registrasi Masuk</div>
                    <div class="fw-semibold text-dark dc-tabular mt-1">
                        Sadap {{ $unit->collection_date->translatedFormat('d M Y') }} &middot; Masuk {{ $unit->stored_at->translatedFormat('d M Y, H:i') }} WIB
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="dc-caption">Dicatat Oleh Petugas Logistik</div>
                    <div class="fw-semibold text-dark mt-1">{{ $unit->recorder?->name }}</div>
                </div>
                @if ($unit->notes)
                    <div class="col-12">
                        <div class="p-3 rounded-4 bg-light border">
                            <div class="dc-caption fw-semibold text-dark mb-1">Catatan Logistik:</div>
                            <div class="small text-secondary">{{ $unit->notes }}</div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection

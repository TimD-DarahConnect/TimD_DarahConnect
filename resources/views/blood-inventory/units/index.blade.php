@extends('layouts.app')

@section('title', 'Inventori & Rantai Dingin Stok Darah')

@section('content')
<section class="py-4 py-lg-5">
    <div class="container">
        <!-- Header -->
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb mb-0 dc-caption">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Inventori Kulkas Darah</li>
                    </ol>
                </nav>
                <div class="dc-eyebrow">Logistik &amp; Rantai Dingin UDD PMI</div>
                <h1 class="dc-title-1 mt-1 mb-1">Inventori Stok Kantong Darah</h1>
                <p class="dc-caption mb-0">
                    Pemantauan stok darah lolos uji lab IMLTD per komponen (WB, PRC, TC, FFP) diurutkan otomatis berdasarkan <strong>FEFO (First Expired, First Out)</strong>.
                    @if ($facility)
                        <span class="fw-semibold text-dark">&middot; {{ $facility->name }}</span>
                    @endif
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                @if (Route::has('inventory.alerts.index'))
                    <a href="{{ route('inventory.alerts.index') }}" class="btn btn-dc-secondary">
                        <i class="bi bi-exclamation-diamond text-danger"></i>
                        Stok Kritis
                    </a>
                @endif
                @if (Route::has('inventory.mutations.index'))
                    <a href="{{ route('inventory.mutations.index') }}" class="btn btn-dc-secondary">
                        <i class="bi bi-arrow-left-right"></i>
                        Buku Mutasi
                    </a>
                @endif
                <a href="{{ route('inventory.units.create') }}" class="btn btn-dc-primary">
                    <i class="bi bi-plus-lg"></i>
                    Tambah Kantong Lolos Lab
                </a>
            </div>
        </div>

        <!-- Top KPI Summary -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Kantong Tersedia</div>
                    <div class="dc-title-1 dc-tabular text-success mt-1 mb-0">{{ $summary['available_total'] }}</div>
                    <div class="dc-caption mt-1">Siap distribusi &amp; crossmatch</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Mendekati Kedaluwarsa</div>
                    <div class="dc-title-1 dc-tabular text-warning-emphasis mt-1 mb-0">{{ $summary['near_expiry'] }}</div>
                    <div class="dc-caption mt-1">Sisa umur simpan ≤ {{ \App\Models\BloodUnit::NEAR_EXPIRY_DAYS }} hari</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Sedang Direservasi</div>
                    <div class="dc-title-1 dc-tabular text-dark mt-1 mb-0">{{ $summary['reserved'] }}</div>
                    <div class="dc-caption mt-1">Proses uji silang / transfer</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Telah Dikeluarkan</div>
                    <div class="dc-title-1 dc-tabular text-secondary mt-1 mb-0">{{ $summary['dispensed'] }}</div>
                    <div class="dc-caption mt-1">Tercatat pada mutasi keluar</div>
                </div>
            </div>
        </div>

        <!-- Component Cold-Chain Breakdown -->
        <div class="row g-3 mb-4">
            @foreach ($components as $comp)
                <div class="col-sm-6 col-lg-3">
                    <a
                        href="{{ route('inventory.units.index', array_merge($filters, ['component' => $filters['component'] === $comp->value ? 'all' : $comp->value])) }}"
                        class="dc-card p-3 d-block text-decoration-none dc-pressable h-100 {{ $filters['component'] === $comp->value ? 'border-danger border-2' : '' }}"
                    >
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span class="badge rounded-pill {{ $filters['component'] === $comp->value ? 'text-bg-danger' : 'text-bg-light border text-dark' }} fw-bold">
                                {{ $comp->value }}
                            </span>
                            <span class="dc-title-2 dc-tabular text-dark mb-0">{{ $componentCounts[$comp->value] ?? 0 }}</span>
                        </div>
                        <div class="fw-semibold small text-dark text-truncate">{{ $comp->label() }}</div>
                        <div class="dc-caption dc-tabular mt-1">
                            <i class="bi bi-thermometer-half text-danger"></i> {{ $comp->storageTempLabel() }}
                        </div>
                    </a>
                </div>
            @endforeach
        </div>

        <!-- Filter Bar -->
        <div class="dc-card p-3 p-md-4 mb-4">
            <form method="GET" action="{{ route('inventory.units.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label for="filter_q" class="form-label small mb-1">Cari Barcode / Kulkas / Lab</label>
                    <input
                        type="search"
                        id="filter_q"
                        name="q"
                        value="{{ $filters['q'] }}"
                        class="form-control form-control-sm dc-tabular"
                        placeholder="DC-BAG-..., REF-PRC-01..."
                    >
                </div>
                <div class="col-6 col-md-2">
                    <label for="filter_component" class="form-label small mb-1">Komponen</label>
                    <select id="filter_component" name="component" class="form-select form-select-sm">
                        <option value="all">Semua</option>
                        @foreach ($components as $comp)
                            <option value="{{ $comp->value }}" @selected($filters['component'] === $comp->value)>{{ $comp->value }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="filter_blood_group" class="form-label small mb-1">Golongan</label>
                    <select id="filter_blood_group" name="blood_group" class="form-select form-select-sm">
                        <option value="all">Semua</option>
                        @foreach ($bloodGroups as $bg)
                            <option value="{{ $bg }}" @selected($filters['blood_group'] === $bg)>{{ $bg }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="filter_status" class="form-label small mb-1">Status Kantong</label>
                    <select id="filter_status" name="status" class="form-select form-select-sm">
                        <option value="all" @selected($filters['status'] === 'all')>Semua Status</option>
                        @foreach ($statuses as $st)
                            <option value="{{ $st->value }}" @selected($filters['status'] === $st->value)>{{ $st->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-dc-primary btn-sm flex-grow-1">Terapkan</button>
                    <a href="{{ route('inventory.units.index') }}" class="btn btn-dc-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>

        <!-- FEFO Inventory List -->
        <div class="dc-card p-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div>
                    <div class="dc-eyebrow">Urutan Prioritas Pengeluaran (FEFO)</div>
                    <h2 class="dc-title-3 mb-0 mt-1">Daftar Kantong Darah di Penyimpanan</h2>
                </div>
                <span class="dc-caption dc-tabular">Menampilkan {{ $units->count() }} dari {{ $units->total() }} kantong</span>
            </div>

            <div class="vstack gap-3">
                @forelse ($units as $unit)
                    <div class="p-3 p-md-4 rounded-4 border {{ $unit->is_expired ? 'border-danger bg-danger-subtle bg-opacity-10' : ($unit->is_near_expiry ? 'border-warning bg-warning-subtle bg-opacity-10' : 'bg-white') }}">
                        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
                            <div class="d-flex align-items-start gap-3">
                                <span class="dc-blood-badge flex-shrink-0">{{ $unit->blood_group_label }}</span>
                                <div>
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                        <span class="fw-bold text-dark dc-tabular">{{ $unit->bag_barcode }}</span>
                                        <span class="badge rounded-pill text-bg-dark dc-tabular">{{ $unit->component_type->value }} &middot; {{ $unit->volume_ml }} ml</span>
                                        <span class="dc-pill {{ $unit->status->pillClass() }}">
                                            <i class="bi {{ $unit->status->icon() }}"></i>
                                            {{ $unit->status->label() }}
                                        </span>
                                        @if ($unit->is_near_expiry)
                                            <span class="dc-pill dc-pill-warning dc-tabular">
                                                <i class="bi bi-hourglass-bottom"></i>
                                                Kedaluwarsa {{ $unit->days_until_expiry }} hari lagi
                                            </span>
                                        @elseif ($unit->is_expired)
                                            <span class="dc-pill dc-pill-critical">
                                                <i class="bi bi-exclamation-octagon-fill"></i>
                                                Melewati Masa Simpan
                                            </span>
                                        @endif
                                    </div>

                                    <div class="dc-caption dc-tabular">
                                        <i class="bi bi-box-seam me-1"></i><strong>{{ $unit->storage_unit_code }}</strong>
                                        &middot; <i class="bi bi-thermometer-half text-danger"></i> {{ number_format($unit->storage_temperature_c, 1) }} °C
                                        &middot; Lab IMLTD: <strong>{{ $unit->imltd_lab_ref }}</strong>
                                    </div>
                                    <div class="dc-caption dc-tabular mt-1">
                                        Sadap: {{ $unit->collection_date->translatedFormat('d M Y') }}
                                        &middot; Kedaluwarsa: <strong class="{{ $unit->is_expired || $unit->is_near_expiry ? 'text-danger' : 'text-dark' }}">{{ $unit->expires_at->translatedFormat('d M Y') }}</strong>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                                <a href="{{ route('inventory.units.show', $unit) }}" class="btn btn-dc-secondary btn-sm">
                                    Paspor Kantong
                                </a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="p-5 text-center rounded-4 border bg-light">
                        <i class="bi bi-box-seam text-secondary fs-2 d-block mb-2"></i>
                        <div class="fw-semibold text-dark">Tidak ada kantong darah yang sesuai filter</div>
                        <p class="dc-caption mb-3">Tambahkan kantong darah baru yang telah dinyatakan Non-Reaktif uji lab IMLTD.</p>
                        <a href="{{ route('inventory.units.create') }}" class="btn btn-dc-primary btn-sm">
                            Tambah Kantong Stok
                        </a>
                    </div>
                @endforelse
            </div>

            @if ($units->hasPages())
                <div class="mt-4">
                    {{ $units->links() }}
                </div>
            @endif
        </div>
    </div>
</section>
@endsection

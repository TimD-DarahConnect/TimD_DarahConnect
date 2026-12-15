@extends('layouts.app')

@section('title', 'Buku Mutasi Pengeluaran Stok Darah')

@section('content')
<section class="py-4 py-lg-5">
    <div class="container">
        <!-- Header -->
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb mb-0 dc-caption">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('inventory.units.index') }}" class="text-decoration-none text-secondary">Inventori Stok</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Buku Mutasi Stok</li>
                    </ol>
                </nav>
                <div class="dc-eyebrow">Audit Logistik &amp; Rantai Dingin UDD</div>
                <h1 class="dc-title-1 mt-1 mb-1">Buku Mutasi Pengeluaran Stok Darah</h1>
                <p class="dc-caption mb-0">
                    Catatan <em>immutable ledger</em> seluruh pergerakan keluar kantong darah (transfusi pasien, transfer antar-faskes, dan afkir/kedaluwarsa) dengan penguncian transaksi atomik.
                    @if ($facility)
                        <span class="fw-semibold text-dark">&middot; {{ $facility->name }}</span>
                    @endif
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('inventory.units.index') }}" class="btn btn-dc-secondary">
                    <i class="bi bi-snow2"></i>
                    Inventori Kulkas
                </a>
                @if (Route::has('inventory.alerts.index'))
                    <a href="{{ route('inventory.alerts.index') }}" class="btn btn-dc-secondary">
                        <i class="bi bi-exclamation-diamond text-danger"></i>
                        Stok Kritis
                    </a>
                @endif
                <a href="{{ route('inventory.mutations.create') }}" class="btn btn-dc-primary">
                    <i class="bi bi-box-arrow-up-right"></i>
                    Catat Mutasi Keluar
                </a>
            </div>
        </div>

        <!-- KPI Summary Row -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Total Mutasi Tercatat</div>
                    <div class="dc-title-1 dc-tabular mt-1 mb-0">{{ $summary['total_mutations'] }}</div>
                    <div class="dc-caption mt-1">Entri audit tidak dapat diubah</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Transfusi Pasien RS</div>
                    <div class="dc-title-1 dc-tabular text-success mt-1 mb-0">{{ $summary['patient_transfusion'] }}</div>
                    <div class="dc-caption mt-1">Kantong keluar untuk pasien</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Transfer Antar-Faskes</div>
                    <div class="dc-title-1 dc-tabular text-warning-emphasis mt-1 mb-0">{{ $summary['inter_udd_transfer'] }}</div>
                    <div class="dc-caption mt-1">Droping ke BDRS / UDD lain</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Afkir / Kedaluwarsa</div>
                    <div class="dc-title-1 dc-tabular text-danger mt-1 mb-0">{{ $summary['expired_damaged'] }}</div>
                    <div class="dc-caption mt-1">Dimusnahkan sesuai SOP B3</div>
                </div>
            </div>
        </div>

        <!-- Book-to-Physical Stock Reconciliation Strip -->
        <div class="dc-card p-3 p-md-4 mb-4 bg-light border-0">
            <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-shield-lock-fill text-success fs-4"></i>
                    <div>
                        <div class="fw-bold small text-dark">Rekonsiliasi Saldo Buku vs Fisik Kulkas (Atomic Lock)</div>
                        <div class="dc-caption">Setiap mutasi mengunci baris kantong secara atomik sehingga saldo selalu konsisten.</div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2 small dc-tabular">
                    <span class="dc-pill dc-pill-success">Tersedia: <strong>{{ $summary['units_available'] }}</strong></span>
                    <span class="dc-pill dc-pill-warning">Direservasi: <strong>{{ $summary['units_reserved'] }}</strong></span>
                    <span class="dc-pill dc-pill-neutral">Dikeluarkan: <strong>{{ $summary['units_dispensed'] }}</strong></span>
                    <span class="dc-pill dc-pill-critical">Afkir: <strong>{{ $summary['units_discarded'] }}</strong></span>
                </div>
            </div>
        </div>

        <!-- Filter & Immutable Ledger Table -->
        <div class="dc-card p-4">
            <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-3">
                <div>
                    <div class="dc-eyebrow">Riwayat Audit Logistik</div>
                    <h2 class="dc-title-3 mb-0 mt-1">Daftar Mutasi Kantong Darah</h2>
                </div>

                <form action="{{ route('inventory.mutations.index') }}" method="GET" class="d-flex flex-wrap gap-2">
                    <input
                        type="text"
                        name="q"
                        value="{{ $search }}"
                        class="form-control form-control-sm"
                        style="min-width: 15rem;"
                        placeholder="Cari kode mutasi, barcode, referensi..."
                    >
                    <select name="type" class="form-select form-select-sm" style="width: auto;">
                        <option value="all">Semua Jenis Mutasi</option>
                        @foreach ($mutationTypes as $mt)
                            <option value="{{ $mt->value }}" @selected($typeFilter === $mt->value)>{{ $mt->shortLabel() }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-dc-secondary btn-sm">
                        <i class="bi bi-funnel"></i> Filter
                    </button>
                    @if ($search !== '' || $typeFilter !== 'all')
                        <a href="{{ route('inventory.mutations.index') }}" class="btn btn-dc-soft btn-sm">Reset</a>
                    @endif
                </form>
            </div>

            @if ($mutations->isEmpty())
                <div class="text-center py-5 text-secondary">
                    <i class="bi bi-journal-check fs-1 d-block mb-2 opacity-50"></i>
                    <div class="fw-semibold text-dark">Belum ada catatan mutasi sesuai filter.</div>
                    <div class="dc-caption mt-1">Klik "Catat Mutasi Keluar" untuk mencatat pengeluaran atau afkir kantong darah.</div>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light small text-secondary">
                            <tr>
                                <th>Kode Mutasi &amp; Waktu</th>
                                <th>Kantong Darah</th>
                                <th>Jenis Mutasi</th>
                                <th>Transisi Status</th>
                                <th>Tujuan / Penerima</th>
                                <th class="text-end">Bukti</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @foreach ($mutations as $mut)
                                <tr>
                                    <td>
                                        <div class="fw-bold dc-tabular text-dark">{{ $mut->mutation_code }}</div>
                                        <div class="dc-caption dc-tabular">{{ $mut->mutated_at->translatedFormat('d M Y, H:i') }} WIB</div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge rounded-pill bg-danger-subtle text-danger fw-bold">
                                                {{ $mut->bloodUnit?->blood_group_label ?: '--' }}
                                            </span>
                                            <div>
                                                <div class="fw-semibold dc-tabular text-dark">{{ $mut->bloodUnit?->bag_barcode }}</div>
                                                <div class="dc-caption">{{ $mut->bloodUnit?->component_type?->value }} &middot; {{ $mut->bloodUnit?->volume_ml }} ml</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="dc-pill {{ $mut->mutation_type->pillClass() }}">
                                            <i class="bi {{ $mut->mutation_type->icon() }}"></i>
                                            {{ $mut->mutation_type->shortLabel() }}
                                        </span>
                                    </td>
                                    <td class="dc-tabular">
                                        <span class="text-secondary">{{ $mut->previous_status->label() }}</span>
                                        <i class="bi bi-arrow-right mx-1 text-danger"></i>
                                        <strong class="text-dark">{{ $mut->new_status->label() }}</strong>
                                    </td>
                                    <td>
                                        <div class="fw-medium text-dark">
                                            {{ $mut->destinationFacility?->name ?? $mut->recipient_name ?? 'Internal UDD' }}
                                        </div>
                                        @if ($mut->reference_code)
                                            <div class="dc-caption dc-tabular">Ref: {{ $mut->reference_code }}</div>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('inventory.mutations.show', $mut) }}" class="btn btn-dc-secondary btn-sm">
                                            Detail Audit
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($mutations->hasPages())
                    <div class="mt-3 pt-3 border-top">
                        {{ $mutations->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</section>
@endsection

@extends('layouts.app')

@section('title', 'Surat Permintaan Darah (SPD) & Transfer Antar-Faskes')

@section('content')
<section class="py-4 py-lg-5">
    <div class="container">
        <!-- Header -->
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb mb-0 dc-caption">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Transfer &amp; SPD Antar-Faskes</li>
                    </ol>
                </nav>
                <div class="dc-eyebrow">Distribusi Logistik BDRS &amp; UDD PMI</div>
                <h1 class="dc-title-1 mt-1 mb-1">Surat Permintaan Darah (SPD) Transfer</h1>
                <p class="dc-caption mb-0">
                    Pengelolaan permintaan droping stok darah antar-fasilitas kesehatan beserta pemantauan rantai dingin (<em>cold chain</em>).
                    @if ($facility)
                        <span class="fw-semibold text-dark">&middot; {{ $facility->name }}</span>
                    @endif
                </p>
            </div>

            @if ($canCreateSpd)
                <a href="{{ route('transfers.create') }}" class="btn btn-dc-primary">
                    <i class="bi bi-file-earmark-plus-fill"></i>
                    Buat SPD Transfer Baru
                </a>
            @endif
        </div>

        <!-- KPI Summary -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Total Dokumen SPD</div>
                    <div class="dc-title-1 dc-tabular mt-1 mb-0">{{ $summary['total'] }}</div>
                    <div class="dc-caption mt-1">Riwayat permintaan transfer</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Menunggu Otorisasi UDD</div>
                    <div class="dc-title-1 dc-tabular text-warning-emphasis mt-1 mb-0">{{ $summary['submitted'] }}</div>
                    <div class="dc-caption mt-1">Antrean logistik penyuplai</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Dalam Pengiriman</div>
                    <div class="dc-title-1 dc-tabular text-danger mt-1 mb-0">{{ $summary['in_transit'] }}</div>
                    <div class="dc-caption mt-1">Coolbox menuju BDRS RS</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Selesai Diterima Valid</div>
                    <div class="dc-title-1 dc-tabular text-success mt-1 mb-0">{{ $summary['received'] }}</div>
                    <div class="dc-caption mt-1">Terverifikasi suhu tiba</div>
                </div>
            </div>
        </div>

        <!-- Filter & List -->
        <div class="dc-card p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
                <div class="d-flex flex-wrap gap-2">
                    @foreach ([
                        'all' => 'Semua SPD',
                        'submitted' => 'Menunggu Otorisasi',
                        'in_transit' => 'Dalam Pengiriman',
                        'received' => 'Selesai Diterima',
                        'cancelled' => 'Dibatalkan',
                    ] as $key => $label)
                        <a
                            href="{{ route('transfers.index', ['status' => $key, 'q' => $search ?: null]) }}"
                            class="btn btn-sm {{ $statusFilter === $key ? 'btn-dc-primary' : 'btn-dc-secondary' }}"
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                <form method="GET" action="{{ route('transfers.index') }}" class="d-flex gap-2">
                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                    <input
                        type="search"
                        name="q"
                        value="{{ $search }}"
                        class="form-control form-control-sm"
                        style="width: 14rem;"
                        placeholder="Cari nomor SPD / faskes..."
                    >
                    <button type="submit" class="btn btn-dc-secondary btn-sm">Cari</button>
                </form>
            </div>

            <div class="vstack gap-3">
                @forelse ($transfers as $spd)
                    <div class="p-3 p-md-4 rounded-4 border bg-white">
                        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
                            <div>
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <span class="fw-bold text-dark dc-tabular">{{ $spd->spd_number }}</span>
                                    <span class="dc-pill {{ $spd->status->pillClass() }}">
                                        <i class="bi {{ $spd->status->icon() }}"></i>
                                        {{ $spd->status->label() }}
                                    </span>
                                    <span class="dc-pill {{ $spd->urgency_level->pillClass() }}">
                                        {{ $spd->urgency_level->label() }}
                                    </span>
                                </div>

                                <div class="fw-semibold small text-dark mb-1">{{ $spd->clinical_purpose }}</div>

                                <div class="dc-caption mb-2">
                                    <i class="bi bi-hospital text-danger me-1"></i>{{ $spd->requestingFacility?->name }}
                                    <i class="bi bi-arrow-right mx-1"></i>
                                    <i class="bi bi-building text-secondary me-1"></i>{{ $spd->targetUddFacility?->name }}
                                    &middot; Target Tiba: <strong class="dc-tabular">{{ $spd->needed_at->translatedFormat('d M Y, H:i') }} WIB</strong>
                                </div>

                                <div class="d-flex flex-wrap gap-2 small dc-tabular">
                                    @foreach ($spd->items as $item)
                                        <span class="badge rounded-pill text-bg-light border text-dark">
                                            <strong class="text-danger">{{ $item->blood_group_label }}</strong>
                                            {{ $item->component_type->value }} &times; {{ $item->quantity_requested }} Kantong
                                        </span>
                                    @endforeach
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                                <a href="{{ route('transfers.show', $spd) }}" class="btn btn-dc-secondary btn-sm">
                                    Lihat Dokumen SPD
                                </a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="p-5 text-center rounded-4 border bg-light">
                        <i class="bi bi-truck text-secondary fs-2 d-block mb-2"></i>
                        <div class="fw-semibold text-dark">Belum ada Surat Permintaan Darah (SPD)</div>
                        <p class="dc-caption mb-3">Ajukan SPD resmi untuk meminta pengiriman stok darah dari UDD PMI mitra.</p>
                        @if ($canCreateSpd)
                            <a href="{{ route('transfers.create') }}" class="btn btn-dc-primary btn-sm">
                                Buat SPD Pertama
                            </a>
                        @endif
                    </div>
                @endforelse
            </div>

            @if ($transfers->hasPages())
                <div class="mt-4">
                    {{ $transfers->links() }}
                </div>
            @endif
        </div>
    </div>
</section>
@endsection

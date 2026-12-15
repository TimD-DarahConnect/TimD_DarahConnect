@extends('layouts.app')

@section('title', 'Uji Silang Serasi (Crossmatch) BDRS & UDD')

@section('content')
<section class="py-4 py-lg-5">
    <div class="container">
        <!-- Header -->
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb mb-0 dc-caption">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Uji Silang Serasi (Crossmatch)</li>
                    </ol>
                </nav>
                <div class="dc-eyebrow">Keamanan Transfusi BDRS &amp; UDD</div>
                <h1 class="dc-title-1 mt-1 mb-1">Uji Silang Serasi (Crossmatch Test)</h1>
                <p class="dc-caption mb-0">
                    Pencatatan uji kecocokan serologis antara kantong darah donor dan sampel darah pasien sebelum darah diserahterimakan melalui BAST.
                    @if ($facility)
                        <span class="fw-semibold text-dark">&middot; {{ $facility->name }}</span>
                    @endif
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                @if (Route::has('handovers.bast.index'))
                    <a href="{{ route('handovers.bast.index') }}" class="btn btn-dc-secondary">
                        <i class="bi bi-file-earmark-check"></i>
                        Daftar BAST Digital
                    </a>
                @endif
                <a href="{{ route('handovers.crossmatches.create') }}" class="btn btn-dc-primary">
                    <i class="bi bi-plus-lg"></i>
                    Catat Uji Crossmatch Baru
                </a>
            </div>
        </div>

        <!-- KPI Summary -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Total Uji Crossmatch</div>
                    <div class="dc-title-1 dc-tabular mt-1 mb-0">{{ $summary['total'] }}</div>
                    <div class="dc-caption mt-1">Rekam serologi laboratorium</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Kompatibel (Siap BAST)</div>
                    <div class="dc-title-1 dc-tabular text-success mt-1 mb-0">{{ $summary['compatible'] }}</div>
                    <div class="dc-caption mt-1">Kantong tereservasi aman</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Inkompatibel / Ditahan</div>
                    <div class="dc-title-1 dc-tabular text-danger mt-1 mb-0">{{ $summary['incompatible'] }}</div>
                    <div class="dc-caption mt-1">Dicegah dari transfusi tidak aman</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Permohonan Aktif Menunggu</div>
                    <div class="dc-title-1 dc-tabular text-warning-emphasis mt-1 mb-0">{{ $summary['active_requests'] }}</div>
                    <div class="dc-caption mt-1">Belum terpenuhi penuh</div>
                </div>
            </div>
        </div>

        <div class="row g-4 align-items-start">
            <!-- Left: Active Patient Blood Requests Needing Crossmatch -->
            <div class="col-lg-4">
                <div class="dc-card p-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div>
                            <div class="dc-eyebrow">Antrean Pasien Aktif</div>
                            <h2 class="dc-title-3 mb-0 mt-1">Butuh Uji Crossmatch</h2>
                        </div>
                        <span class="dc-pill dc-pill-critical dc-tabular">{{ $activeRequests->count() }}</span>
                    </div>

                    <div class="vstack gap-2">
                        @forelse ($activeRequests as $req)
                            <div class="p-3 rounded-4 border bg-light">
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                    <span class="fw-semibold small text-dark text-truncate">{{ $req->patient_name }}</span>
                                    <span class="badge text-bg-danger dc-tabular">{{ $req->blood_group_label }} {{ $req->component_type->value }}</span>
                                </div>
                                <div class="dc-caption dc-tabular mb-2">
                                    <strong>{{ $req->request_code }}</strong>
                                    &middot; Terpenuhi {{ $req->bags_fulfilled }}/{{ $req->bags_needed }} kantong
                                </div>
                                <a href="{{ route('handovers.crossmatches.create', ['blood_request_id' => $req->id]) }}" class="btn btn-dc-secondary btn-sm w-100 dc-pressable">
                                    <i class="bi bi-eyedropper text-danger"></i>
                                    Uji Silang Serasi
                                </a>
                            </div>
                        @empty
                            <div class="p-3 rounded-4 border bg-light text-center dc-caption">
                                Tidak ada permohonan darah aktif yang membutuhkan kantong saat ini.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Right: Crossmatch Records List -->
            <div class="col-lg-8">
                <div class="dc-card p-4">
                    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
                        <div>
                            <div class="dc-eyebrow">Buku Kerja Laboratorium</div>
                            <h2 class="dc-title-3 mb-0 mt-1">Riwayat Uji Silang Serasi</h2>
                        </div>

                        <form method="GET" action="{{ route('handovers.crossmatches.index') }}" class="d-flex flex-wrap gap-2">
                            <input type="hidden" name="result" value="{{ $resultFilter }}">
                            <input
                                type="search"
                                name="q"
                                value="{{ $search }}"
                                class="form-control form-control-sm"
                                style="width: 14rem;"
                                placeholder="Cari kode, pasien, barcode..."
                            >
                            <button type="submit" class="btn btn-dc-secondary btn-sm">Cari</button>
                        </form>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mb-3">
                        @foreach ([
                            'all' => 'Semua Hasil',
                            'compatible' => 'Kompatibel (Siap BAST)',
                            'incompatible' => 'Inkompatibel / Ditahan',
                        ] as $key => $label)
                            <a
                                href="{{ route('handovers.crossmatches.index', ['result' => $key, 'q' => $search ?: null]) }}"
                                class="btn btn-sm {{ $resultFilter === $key ? 'btn-dc-primary' : 'btn-dc-secondary' }}"
                            >
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>

                    <div class="vstack gap-3">
                        @forelse ($crossmatches as $xmt)
                            <div class="p-3 p-md-4 rounded-4 border bg-white">
                                <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                                    <div class="d-flex align-items-start gap-3">
                                        <span class="dc-blood-badge flex-shrink-0">
                                            {{ $xmt->bloodRequest?->blood_group_label ?: '--' }}
                                        </span>
                                        <div>
                                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                                <span class="fw-bold text-dark">{{ $xmt->bloodRequest?->patient_name }}</span>
                                                <span class="dc-pill {{ $xmt->result->pillClass() }}">
                                                    <i class="bi {{ $xmt->result->icon() }}"></i>
                                                    {{ $xmt->result->label() }}
                                                </span>
                                            </div>
                                            <div class="dc-caption dc-tabular mb-2">
                                                <strong>{{ $xmt->crossmatch_code }}</strong>
                                                &middot; Kantong: <strong>{{ $xmt->bloodUnit?->bag_barcode }}</strong> ({{ $xmt->bloodUnit?->blood_group_label }} {{ $xmt->bloodUnit?->component_type?->value }})
                                                &middot; Sampel: {{ $xmt->patient_sample_code }}
                                            </div>
                                            <div class="dc-caption dc-tabular">
                                                {{ $xmt->phase_summary_label }}
                                                &middot; {{ $xmt->tested_at->translatedFormat('d M Y, H:i') }} WIB
                                            </div>
                                        </div>
                                    </div>

                                    <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                                        <a href="{{ route('handovers.crossmatches.show', $xmt) }}" class="btn btn-dc-secondary btn-sm">
                                            Rincian Lab
                                        </a>
                                        @if ($xmt->isCompatible() && Route::has('handovers.bast.create') && ! $xmt->hasBastHandover())
                                            <a href="{{ route('handovers.bast.create', ['crossmatch_id' => $xmt->id]) }}" class="btn btn-dc-primary btn-sm">
                                                <i class="bi bi-file-earmark-check"></i>
                                                Terbitkan BAST
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="p-5 text-center rounded-4 border bg-light">
                                <i class="bi bi-eyedropper text-secondary fs-2 d-block mb-2"></i>
                                <div class="fw-semibold text-dark">Belum ada catatan uji silang serasi</div>
                                <p class="dc-caption mb-3">Mulai uji kecocokan antara sampel darah pasien dan kantong donor dari inventori tersedia.</p>
                                <a href="{{ route('handovers.crossmatches.create') }}" class="btn btn-dc-primary btn-sm">
                                    Catat Uji Crossmatch Pertama
                                </a>
                            </div>
                        @endforelse
                    </div>

                    @if ($crossmatches->hasPages())
                        <div class="mt-4">
                            {{ $crossmatches->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

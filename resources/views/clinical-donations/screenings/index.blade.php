@extends('layouts.app')

@section('title', 'Uji Saring Laboratorium IMLTD UDD')

@section('content')
<section class="py-4 py-lg-5">
    <div class="container">
        <!-- Header -->
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb mb-0 dc-caption">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('clinical.examinations.index') }}" class="text-decoration-none text-secondary">Pelayanan Klinis</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Laboratorium IMLTD</li>
                    </ol>
                </nav>
                <div class="dc-eyebrow">Laboratorium Skrining Infeksi Menular UDD PMI</div>
                <h1 class="dc-title-1 mt-1 mb-1">Uji Saring Laboratorium IMLTD</h1>
                <p class="dc-caption mb-0">
                    Validasi keamanan transfusi 4 parameter wajib (<strong>HIV, Hepatitis B / HBsAg, Hepatitis C / Anti-HCV, Sifilis</strong>) dengan aturan <em>zero-tolerance</em>.
                    @if ($facility)
                        <span class="fw-semibold text-dark">&middot; {{ $facility->name }}</span>
                    @endif
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('clinical.examinations.index') }}" class="btn btn-dc-secondary">
                    <i class="bi bi-heart-pulse"></i>
                    Pemeriksaan Fisik
                </a>
                <a href="{{ route('clinical.donations.index') }}" class="btn btn-dc-secondary">
                    <i class="bi bi-droplet-half"></i>
                    Flebotomi
                </a>
                <a href="{{ route('clinical.screenings.create') }}" class="btn btn-dc-primary">
                    <i class="bi bi-plus-lg"></i>
                    Input Hasil Lab IMLTD
                </a>
            </div>
        </div>

        <!-- KPI Summary Row -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Antrean Uji Lab</div>
                    <div class="dc-title-1 dc-tabular text-warning-emphasis mt-1 mb-0">{{ $summary['pending_queue'] }}</div>
                    <div class="dc-caption mt-1">Kantong flebotomi belum diuji</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Total Diuji IMLTD</div>
                    <div class="dc-title-1 dc-tabular mt-1 mb-0">{{ $summary['total_screened'] }}</div>
                    <div class="dc-caption mt-1">Sampel selesai diverifikasi</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Lolos Aman (Non-Reaktif)</div>
                    <div class="dc-title-1 dc-tabular text-success mt-1 mb-0">{{ $summary['cleared'] }}</div>
                    <div class="dc-caption mt-1">Siap masuk kulkas inventori</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Karantina &amp; Afkir B3</div>
                    <div class="dc-title-1 dc-tabular text-danger mt-1 mb-0">{{ $summary['quarantined'] }}</div>
                    <div class="dc-caption mt-1">Terkunci dari jalur distribusi</div>
                </div>
            </div>
        </div>

        <!-- Pending Laboratory Queue -->
        <div class="dc-card p-4 mb-4">
            <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 mb-3">
                <div>
                    <div class="dc-eyebrow">Antrean Kerja Analis Lab</div>
                    <h2 class="dc-title-3 mb-0 mt-1">Kantong Hasil Flebotomi Menunggu Uji IMLTD</h2>
                </div>
                <span class="dc-pill dc-pill-warning dc-tabular">{{ $pendingQueue->count() }} kantong menunggu</span>
            </div>

            @if ($pendingQueue->isEmpty())
                <div class="p-3 rounded-4 bg-light text-secondary small d-flex align-items-center gap-2">
                    <i class="bi bi-check2-circle text-success fs-5"></i>
                    <span>Seluruh kantong hasil flebotomi saat ini telah selesai melalui uji saring Lab IMLTD.</span>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light small text-secondary">
                            <tr>
                                <th>Barcode Kantong</th>
                                <th>Gol. &amp; Komponen</th>
                                <th>Waktu Sadap</th>
                                <th>Petugas Flebotomi</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @foreach ($pendingQueue as $bag)
                                <tr>
                                    <td class="fw-bold dc-tabular text-dark">
                                        <a href="{{ route('clinical.donations.show', $bag) }}" class="text-decoration-none text-dark">
                                            {{ $bag->bag_barcode }}
                                        </a>
                                        <div class="dc-caption">{{ $bag->donation_code }}</div>
                                    </td>
                                    <td class="dc-tabular">
                                        <span class="badge rounded-pill bg-danger-subtle text-danger fw-bold me-1">{{ $bag->blood_group_label ?: '--' }}</span>
                                        <strong>{{ $bag->component_type->value }}</strong> &middot; {{ $bag->volume_ml }} ml
                                    </td>
                                    <td class="dc-tabular text-secondary">{{ $bag->collected_at->translatedFormat('d M Y, H:i') }} WIB</td>
                                    <td>{{ $bag->phlebotomist?->name }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('clinical.screenings.create', ['donation_id' => $bag->id]) }}" class="btn btn-dc-primary btn-sm">
                                            <i class="bi bi-virus2"></i>
                                            Input Hasil IMLTD
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Finalized Screenings Ledger -->
        <div class="dc-card p-4">
            <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-3">
                <div>
                    <div class="dc-eyebrow">Arsip Verifikasi Keamanan Darah</div>
                    <h2 class="dc-title-3 mb-0 mt-1">Riwayat Hasil Uji Saring Lab IMLTD</h2>
                </div>

                <form action="{{ route('clinical.screenings.index') }}" method="GET" class="d-flex flex-wrap gap-2">
                    <input
                        type="text"
                        name="q"
                        value="{{ $search }}"
                        class="form-control form-control-sm"
                        style="min-width: 14rem;"
                        placeholder="Cari ref lab, barcode, BA afkir..."
                    >
                    <select name="outcome" class="form-select form-select-sm" style="width: auto;">
                        <option value="all">Semua Keputusan Lab</option>
                        @foreach ($outcomes as $out)
                            <option value="{{ $out->value }}" @selected($outcomeFilter === $out->value)>{{ $out->shortLabel() }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-dc-secondary btn-sm">
                        <i class="bi bi-funnel"></i> Filter
                    </button>
                    @if ($search !== '' || $outcomeFilter !== 'all')
                        <a href="{{ route('clinical.screenings.index') }}" class="btn btn-dc-soft btn-sm">Reset</a>
                    @endif
                </form>
            </div>

            @if ($screenings->isEmpty())
                <div class="text-center py-5 text-secondary">
                    <i class="bi bi-shield-check fs-1 d-block mb-2 opacity-50"></i>
                    <div class="fw-semibold text-dark">Belum ada laporan uji saring Lab IMLTD sesuai filter.</div>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light small text-secondary">
                            <tr>
                                <th>Ref. Lab &amp; Waktu</th>
                                <th>Kantong Darah</th>
                                <th>4 Parameter (HIV / HBsAg / HCV / Sifilis)</th>
                                <th>Keputusan Akhir</th>
                                <th class="text-end">Laporan</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @foreach ($screenings as $scr)
                                <tr>
                                    <td>
                                        <div class="fw-bold dc-tabular text-dark">{{ $scr->lab_ref_code }}</div>
                                        <div class="dc-caption dc-tabular">{{ $scr->screened_at->translatedFormat('d M Y, H:i') }} WIB</div>
                                    </td>
                                    <td class="dc-tabular">
                                        <div class="fw-semibold text-dark">{{ $scr->bloodDonation?->bag_barcode }}</div>
                                        <div class="dc-caption">
                                            {{ $scr->bloodDonation?->blood_group_label }} {{ $scr->bloodDonation?->component_type?->value }} &middot; {{ $scr->bloodDonation?->volume_ml }} ml
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-1">
                                            @foreach ($scr->parameter_matrix as $pm)
                                                <span class="badge rounded-pill {{ $pm['is_safe'] ? 'bg-success-subtle text-success-emphasis' : 'bg-danger-subtle text-danger-emphasis' }}">
                                                    {{ explode(' ', $pm['label'])[0] }}: {{ $pm['is_safe'] ? 'NR' : 'REAKTIF' }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td>
                                        <span class="dc-pill {{ $scr->outcome->pillClass() }}">
                                            <i class="bi {{ $scr->outcome->icon() }}"></i>
                                            {{ $scr->outcome->shortLabel() }}
                                        </span>
                                        @if ($scr->disposal_protocol_code)
                                            <div class="dc-caption dc-tabular text-danger mt-1">{{ $scr->disposal_protocol_code }}</div>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('clinical.screenings.show', $scr) }}" class="btn btn-dc-secondary btn-sm">
                                            Detail Lab
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($screenings->hasPages())
                    <div class="mt-3 pt-3 border-top">
                        {{ $screenings->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</section>
@endsection

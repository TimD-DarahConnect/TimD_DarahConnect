@extends('layouts.app')

@section('title', 'Flebotomi & Barcode Kantong Darah UDD')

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
                        <li class="breadcrumb-item active" aria-current="page">Flebotomi &amp; Barcode Kantong</li>
                    </ol>
                </nav>
                <div class="dc-eyebrow">Pelayanan Klinis UDD PMI</div>
                <h1 class="dc-title-1 mt-1 mb-1">Flebotomi &amp; Barcode Kantong Darah</h1>
                <p class="dc-caption mb-0">
                    Pencatatan penyadapan darah pendonor lolos skrining fisik, registrasi barcode fisik kantong unik, serta sinkronisasi penutupan sesi donor.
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
                @if (Route::has('clinical.screenings.index'))
                    <a href="{{ route('clinical.screenings.index') }}" class="btn btn-dc-secondary">
                        <i class="bi bi-virus2"></i>
                        Lab IMLTD
                    </a>
                @endif
                <a href="{{ route('clinical.donations.create') }}" class="btn btn-dc-primary">
                    <i class="bi bi-plus-lg"></i>
                    Catat Flebotomi Baru
                </a>
            </div>
        </div>

        <!-- KPI Summary Row -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Antrean Siap Sadap</div>
                    <div class="dc-title-1 dc-tabular text-primary mt-1 mb-0">{{ $summary['ready_queue'] }}</div>
                    <div class="dc-caption mt-1">Lolos fisik, belum flebotomi</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Total Kantong Disadap</div>
                    <div class="dc-title-1 dc-tabular mt-1 mb-0">{{ $summary['total_bags'] }}</div>
                    <div class="dc-caption mt-1">Total volume <strong class="text-dark dc-tabular">{{ number_format($summary['total_liters'], 2) }} L</strong></div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Menunggu Uji Lab IMLTD</div>
                    <div class="dc-title-1 dc-tabular text-warning-emphasis mt-1 mb-0">{{ $summary['awaiting_imltd'] }}</div>
                    <div class="dc-caption mt-1">Siap skrining 4 parameter lab</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Lolos Uji IMLTD</div>
                    <div class="dc-title-1 dc-tabular text-success mt-1 mb-0">{{ $summary['cleared_imltd'] }}</div>
                    <div class="dc-caption mt-1">Non-reaktif siap masuk stok</div>
                </div>
            </div>
        </div>

        <!-- Ready-for-Phlebotomy Queue -->
        <div class="dc-card p-4 mb-4">
            <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 mb-3">
                <div>
                    <div class="dc-eyebrow">Antrean Ruang Sadap</div>
                    <h2 class="dc-title-3 mb-0 mt-1">Pendonor Lolos Pemeriksaan Fisik (Siap Flebotomi)</h2>
                </div>
                <span class="dc-pill dc-pill-neutral dc-tabular">{{ $readyExaminations->count() }} antrean aktif</span>
            </div>

            @if ($readyExaminations->isEmpty())
                <div class="p-3 rounded-4 bg-light text-secondary small d-flex align-items-center gap-2">
                    <i class="bi bi-check2-circle text-success fs-5"></i>
                    <span>Seluruh pendonor yang lolos pemeriksaan fisik saat ini sudah selesai dicatat flebotominya.</span>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light small text-secondary">
                            <tr>
                                <th>Kode Periksa</th>
                                <th>Pendonor</th>
                                <th>Tanda Vital</th>
                                <th>Rekomendasi</th>
                                <th>Jalur</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @foreach ($readyExaminations as $exam)
                                <tr>
                                    <td class="fw-semibold dc-tabular">
                                        <a href="{{ route('clinical.examinations.show', $exam) }}" class="text-decoration-none text-dark">
                                            {{ $exam->exam_code }}
                                        </a>
                                        <div class="dc-caption">{{ $exam->examined_at->translatedFormat('d M, H:i') }} WIB</div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge rounded-pill bg-danger-subtle text-danger fw-bold">
                                                {{ $exam->donor?->blood_group_label ?: '--' }}
                                            </span>
                                            <div>
                                                <div class="fw-semibold text-dark">{{ $exam->donor?->name }}</div>
                                                <div class="dc-caption">{{ $exam->donor?->email }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="dc-tabular">
                                        <div>TD {{ $exam->blood_pressure_label }}</div>
                                        <div class="dc-caption">Hb {{ number_format($exam->hemoglobin_level, 1) }} g/dL &middot; BB {{ number_format($exam->weight_kg, 0) }} kg</div>
                                    </td>
                                    <td class="dc-tabular fw-semibold text-success">
                                        {{ $exam->recommended_bag_volume_ml ?? 350 }} ml
                                    </td>
                                    <td>
                                        <span class="dc-pill dc-pill-neutral">{{ $exam->checkin_channel_label }}</span>
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('clinical.donations.create', ['examination_id' => $exam->id]) }}" class="btn btn-dc-primary btn-sm">
                                            <i class="bi bi-droplet-half"></i>
                                            Mulai Sadap
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- Recorded Blood Donations Filter & Table -->
        <div class="dc-card p-4">
            <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-3">
                <div>
                    <div class="dc-eyebrow">Log Kantong Hasil Penyadapan</div>
                    <h2 class="dc-title-3 mb-0 mt-1">Daftar Kantong Darah Ber-Barcode</h2>
                </div>

                <form action="{{ route('clinical.donations.index') }}" method="GET" class="d-flex flex-wrap gap-2">
                    <input
                        type="text"
                        name="q"
                        value="{{ $search }}"
                        class="form-control form-control-sm"
                        style="min-width: 14rem;"
                        placeholder="Cari barcode, kode donasi, nama..."
                    >
                    <select name="component" class="form-select form-select-sm" style="width: auto;">
                        <option value="">Semua Komponen</option>
                        @foreach ($components as $comp)
                            <option value="{{ $comp->value }}" @selected($componentFilter === $comp->value)>{{ $comp->value }}</option>
                        @endforeach
                    </select>
                    <select name="status" class="form-select form-select-sm" style="width: auto;">
                        <option value="">Semua Status Lab</option>
                        @foreach ($statuses as $st)
                            <option value="{{ $st->value }}" @selected($statusFilter === $st->value)>{{ $st->label() }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-dc-secondary btn-sm">
                        <i class="bi bi-funnel"></i> Filter
                    </button>
                    @if ($search !== '' || $statusFilter !== '' || $componentFilter !== '')
                        <a href="{{ route('clinical.donations.index') }}" class="btn btn-dc-soft btn-sm">Reset</a>
                    @endif
                </form>
            </div>

            @if ($donations->isEmpty())
                <div class="text-center py-5 text-secondary">
                    <i class="bi bi-upc-scan fs-1 d-block mb-2 opacity-50"></i>
                    <div class="fw-semibold text-dark">Belum ada catatan flebotomi sesuai filter.</div>
                    <div class="dc-caption mt-1">Pilih pendonor dari antrean siap sadap di atas atau klik "Catat Flebotomi Baru".</div>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light small text-secondary">
                            <tr>
                                <th>Barcode Kantong</th>
                                <th>Pendonor &amp; Gol.</th>
                                <th>Komponen &amp; Volume</th>
                                <th>Petugas Sadap</th>
                                <th>Status Lab IMLTD</th>
                                <th class="text-end">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @foreach ($donations as $item)
                                <tr>
                                    <td>
                                        <div class="fw-bold dc-tabular text-dark">
                                            <i class="bi bi-upc me-1 text-danger"></i>{{ $item->bag_barcode }}
                                        </div>
                                        <div class="dc-caption dc-tabular">{{ $item->donation_code }} &middot; {{ $item->collected_at->translatedFormat('d M Y, H:i') }}</div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge rounded-pill bg-danger-subtle text-danger fw-bold">
                                                {{ $item->blood_group_label ?: '--' }}
                                            </span>
                                            <div>
                                                <div class="fw-semibold text-dark">{{ $item->donor?->name }}</div>
                                                <div class="dc-caption">{{ $item->facility?->name }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="dc-tabular">
                                        <div class="fw-semibold text-dark">{{ $item->component_type->value }} &middot; {{ $item->volume_ml }} ml</div>
                                        <div class="dc-caption">{{ $item->bag_type_label }} ({{ $item->duration_minutes }} mnt)</div>
                                    </td>
                                    <td>
                                        <div class="fw-medium text-dark">{{ $item->phlebotomist?->name }}</div>
                                        <div class="dc-caption">{{ $item->venipuncture_arm_label }}</div>
                                    </td>
                                    <td>
                                        <span class="dc-pill {{ $item->status->pillClass() }}">
                                            <i class="bi {{ $item->status->icon() }}"></i>
                                            {{ $item->status->label() }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('clinical.donations.show', $item) }}" class="btn btn-dc-secondary btn-sm">
                                            Label &amp; Detail
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($donations->hasPages())
                    <div class="mt-3 pt-3 border-top">
                        {{ $donations->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</section>
@endsection

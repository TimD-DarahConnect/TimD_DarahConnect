@extends('layouts.app')

@section('title', 'Peringatan Stok Kritis & Serap Lab IMLTD')

@section('content')
@php
    $summary = $dashboard['summary'];
    $matrix = $dashboard['matrix'];
    $criticalAlerts = $dashboard['critical_alerts'];
    $nearExpiry = $dashboard['near_expiry_units'];
    $clearedDonations = $dashboard['cleared_donations'];
@endphp

<section class="py-4 py-lg-5">
    <div class="container">
        <!-- Header -->
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb mb-0 dc-caption">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('inventory.units.index') }}" class="text-decoration-none text-secondary">Inventori Stok</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Peringatan Stok Kritis</li>
                    </ol>
                </nav>
                <div class="dc-eyebrow">Early Warning System Rantai Dingin UDD</div>
                <h1 class="dc-title-1 mt-1 mb-1">Peringatan Stok Kritis &amp; Serap Lab IMLTD</h1>
                <p class="dc-caption mb-0">
                    Matriks pengawasan <em>real-time</em> 8 golongan ABO/Rhesus &times; 4 komponen terhadap ambang batas aman harian, pantauan kedaluwarsa (&le; 5 hari), dan serap cepat kantong lolos IMLTD.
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
                <a href="{{ route('inventory.mutations.index') }}" class="btn btn-dc-secondary">
                    <i class="bi bi-arrow-left-right"></i>
                    Buku Mutasi
                </a>
            </div>
        </div>

        <!-- Critical Alert Banner -->
        @if ($summary['critical_cells'] > 0)
            <div class="dc-card p-4 mb-4 border-danger border-opacity-50 bg-danger-subtle bg-opacity-25">
                <div class="d-flex align-items-start gap-3">
                    <i class="bi bi-exclamation-diamond-fill text-danger fs-3"></i>
                    <div class="flex-grow-1">
                        <div class="dc-eyebrow text-danger">Peringatan Stok Kritis Terdeteksi ({{ $summary['critical_cells'] }} Sel Di Bawah Ambang Aman)</div>
                        <p class="small text-dark mt-1 mb-2">
                            Prioritas utama mobilisasi donor dan penyerapan kantong lolos Lab IMLTD untuk golongan/komponen berikut:
                        </p>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach (array_slice($criticalAlerts, 0, 8) as $alert)
                                <span class="badge rounded-pill text-bg-danger dc-tabular px-3 py-2">
                                    {{ $alert['group'] }} {{ $alert['component'] }}: {{ $alert['available'] }}/{{ $alert['minimum_safe'] }} (kurang {{ $alert['deficit'] }})
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- 4 Alert KPI Cards -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Sel Stok Kritis</div>
                    <div class="dc-title-1 dc-tabular text-danger mt-1 mb-0">{{ $summary['critical_cells'] }}</div>
                    <div class="dc-caption mt-1">Di bawah batas minimum aman</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Sel Status Waspada</div>
                    <div class="dc-title-1 dc-tabular text-warning-emphasis mt-1 mb-0">{{ $summary['warning_cells'] }}</div>
                    <div class="dc-caption mt-1">Mendekati batas buffer harian</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Mendekati Kedaluwarsa</div>
                    <div class="dc-title-1 dc-tabular text-warning-emphasis mt-1 mb-0">{{ $summary['near_expiry_count'] }}</div>
                    <div class="dc-caption mt-1">Sisa umur simpan &le; {{ \App\Models\BloodUnit::NEAR_EXPIRY_DAYS }} hari</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Siap Serap dari Lab IMLTD</div>
                    <div class="dc-title-1 dc-tabular text-success mt-1 mb-0">{{ $summary['cleared_ready_intake'] }}</div>
                    <div class="dc-caption mt-1">Kantong non-reaktif menunggu rak</div>
                </div>
            </div>
        </div>

        <!-- 8 Blood Groups x 4 Components Real-Time Alert Matrix -->
        <div class="dc-card p-4 mb-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-3">
                <div>
                    <div class="dc-eyebrow">Matriks Stok Real-Time (32 Kombinasi)</div>
                    <h2 class="dc-title-3 mb-0 mt-1">8 Golongan ABO/Rhesus &times; 4 Komponen Darah</h2>
                </div>
                <div class="d-flex flex-wrap gap-2 small">
                    <span class="badge rounded-pill bg-danger-subtle text-danger-emphasis">Kritis (&lt; Min)</span>
                    <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis">Waspada (&le; Buffer)</span>
                    <span class="badge rounded-pill bg-success-subtle text-success-emphasis">Aman (&gt; Buffer)</span>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table align-middle mb-0 text-center">
                    <thead class="table-light small text-secondary">
                        <tr>
                            <th class="text-start">Golongan Darah</th>
                            @foreach ($components as $comp)
                                <th>{{ $comp->value }}<div class="fw-normal" style="font-size: 0.72rem;">{{ $comp->storageTempLabel() }}</div></th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="small dc-tabular">
                        @foreach ($matrix as $row)
                            <tr>
                                <td class="text-start">
                                    <span class="badge rounded-pill text-bg-dark px-3 py-2 fw-bold">{{ $row['group'] }}</span>
                                </td>
                                @foreach ($components as $comp)
                                    @php
                                        $cell = $row['cells'][$comp->value];
                                        $cellClass = match ($cell['severity']) {
                                            'critical' => 'bg-danger-subtle text-danger-emphasis border-danger-subtle',
                                            'warning' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
                                            default => 'bg-success-subtle text-success-emphasis border-success-subtle',
                                        };
                                    @endphp
                                    <td>
                                        <div class="p-2 rounded-3 border {{ $cellClass }}">
                                            <div class="fw-bold fs-6">{{ $cell['available'] }} <span class="fw-normal small">/ {{ $cell['minimum_safe'] }}</span></div>
                                            <div style="font-size: 0.7rem;">
                                                @if ($cell['severity'] === 'critical')
                                                    KRITIS (-{{ $cell['deficit'] }})
                                                @elseif ($cell['severity'] === 'warning')
                                                    WASPADA
                                                @else
                                                    AMAN
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <!-- Left: Fast-Intake Queue from IMLTD-Cleared Lab Bags -->
            <div class="col-lg-7">
                <div class="dc-card p-4 h-100">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div>
                            <div class="dc-eyebrow">Integrasi Hulu Lab IMLTD</div>
                            <h2 class="dc-title-3 mb-0 mt-1">Penyerapan Cepat Kantong Lolos IMLTD</h2>
                        </div>
                        <span class="dc-pill dc-pill-success dc-tabular">{{ $clearedDonations->count() }} siap masuk kulkas</span>
                    </div>

                    @if ($clearedDonations->isEmpty())
                        <div class="p-3 rounded-4 bg-light text-secondary small">
                            Tidak ada kantong lolos Lab IMLTD yang menunggu diserap ke kulkas stok saat ini.
                        </div>
                    @else
                        <div class="vstack gap-3">
                            @foreach ($clearedDonations as $don)
                                @php
                                    $suggestedTemp = number_format(($don->component_type->storageTempMin() + $don->component_type->storageTempMax()) / 2, 1);
                                @endphp
                                <form action="{{ route('inventory.alerts.intake') }}" method="POST" class="p-3 rounded-4 border bg-light">
                                    @csrf
                                    <input type="hidden" name="blood_donation_id" value="{{ $don->id }}">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge text-bg-danger fw-bold">{{ $don->blood_group_label }}</span>
                                            <strong class="dc-tabular text-dark">{{ $don->bag_barcode }}</strong>
                                            <span class="dc-caption">{{ $don->component_type->value }} &middot; {{ $don->volume_ml }} ml</span>
                                        </div>
                                        <span class="dc-caption dc-tabular">Sadap: {{ $don->collected_at->translatedFormat('d M Y') }}</span>
                                    </div>
                                    <div class="row g-2 align-items-end">
                                        <div class="col-sm-5">
                                            <label class="dc-caption mb-1 d-block">Lokasi Kulkas / Rak</label>
                                            <input type="text" name="storage_unit_code" value="REF-{{ $don->component_type->value }}-01 / Rak A1" class="form-control form-control-sm" required>
                                        </div>
                                        <div class="col-sm-3">
                                            <label class="dc-caption mb-1 d-block">Suhu (°C)</label>
                                            <input type="number" step="0.1" name="storage_temperature_c" value="{{ $suggestedTemp }}" class="form-control form-control-sm dc-tabular" required>
                                        </div>
                                        <div class="col-sm-4">
                                            <button type="submit" class="btn btn-dc-primary btn-sm w-100">
                                                <i class="bi bi-box-arrow-in-down"></i> Serap ke Stok
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <!-- Right: Minimum Stock Threshold Configuration Form -->
            <div class="col-lg-5">
                <div class="dc-card p-4 h-100">
                    <div class="mb-3">
                        <div class="dc-eyebrow">Konfigurasi Ambang Batas UDD</div>
                        <h2 class="dc-title-3 mb-0 mt-1">Atur Batas Aman Minimum Harian</h2>
                    </div>

                    <form action="{{ route('inventory.alerts.thresholds.update') }}" method="POST" class="vstack gap-3">
                        @csrf
                        @method('PUT')

                        @if (auth()->user()->isAdmin())
                            <div>
                                <label for="facility_id" class="form-label small fw-semibold">Fasilitas UDD</label>
                                <select name="facility_id" id="facility_id" class="form-select form-select-sm">
                                    @foreach ($uddFacilities as $uddFac)
                                        <option value="{{ $uddFac->id }}" @selected($facility && $facility->id === $uddFac->id)>{{ $uddFac->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div class="row g-2">
                            <div class="col-4">
                                <label for="blood_type" class="form-label small fw-semibold">ABO</label>
                                <select name="blood_type" id="blood_type" class="form-select form-select-sm" required>
                                    @foreach ($bloodTypes as $bt)
                                        <option value="{{ $bt->value }}">{{ $bt->value }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-4">
                                <label for="rhesus" class="form-label small fw-semibold">Rhesus</label>
                                <select name="rhesus" id="rhesus" class="form-select form-select-sm" required>
                                    @foreach ($rhesusOptions as $rh)
                                        <option value="{{ $rh->value }}">{{ $rh->value }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-4">
                                <label for="component_type" class="form-label small fw-semibold">Komponen</label>
                                <select name="component_type" id="component_type" class="form-select form-select-sm" required>
                                    @foreach ($components as $comp)
                                        <option value="{{ $comp->value }}">{{ $comp->value }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row g-2">
                            <div class="col-6">
                                <label for="minimum_safe_bags" class="form-label small fw-semibold">Batas Kritis (&lt;)</label>
                                <input type="number" name="minimum_safe_bags" id="minimum_safe_bags" min="0" max="100" value="{{ old('minimum_safe_bags', 3) }}" class="form-control form-control-sm dc-tabular @error('minimum_safe_bags') is-invalid @enderror" required>
                                @error('minimum_safe_bags')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-6">
                                <label for="warning_buffer_bags" class="form-label small fw-semibold">Batas Waspada (&le;)</label>
                                <input type="number" name="warning_buffer_bags" id="warning_buffer_bags" min="0" max="200" value="{{ old('warning_buffer_bags', 5) }}" class="form-control form-control-sm dc-tabular @error('warning_buffer_bags') is-invalid @enderror" required>
                                @error('warning_buffer_bags')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <button type="submit" class="btn btn-dc-primary btn-sm">
                            <i class="bi bi-sliders"></i>
                            Simpan Ambang Batas Harian
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Near-Expiry Watchlist (<= 5 Days) -->
        <div class="dc-card p-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div>
                    <div class="dc-eyebrow">Pantauan Prioritas FEFO</div>
                    <h2 class="dc-title-3 mb-0 mt-1">Kantong Mendekati Kedaluwarsa (&le; {{ \App\Models\BloodUnit::NEAR_EXPIRY_DAYS }} Hari)</h2>
                </div>
                <span class="dc-pill dc-pill-warning dc-tabular">{{ $nearExpiry->count() }} kantong prioritas keluar</span>
            </div>

            @if ($nearExpiry->isEmpty())
                <div class="p-3 rounded-4 bg-light text-secondary small">
                    Tidak ada kantong darah yang mendekati tanggal kedaluwarsa dalam 5 hari ke depan.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0 small">
                        <thead class="table-light text-secondary">
                            <tr>
                                <th>Barcode Kantong</th>
                                <th>Gol. &amp; Komponen</th>
                                <th>Lokasi Rak</th>
                                <th>Tanggal Kedaluwarsa</th>
                                <th class="text-end">Sisa Hari</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="dc-tabular">
                            @foreach ($nearExpiry as $u)
                                <tr>
                                    <td class="fw-bold">{{ $u->bag_barcode }}</td>
                                    <td><span class="badge bg-danger-subtle text-danger fw-bold me-1">{{ $u->blood_group_label }}</span> {{ $u->component_type->value }}</td>
                                    <td>{{ $u->storage_unit_code }}</td>
                                    <td>{{ $u->expires_at->translatedFormat('d M Y') }}</td>
                                    <td class="text-end fw-bold text-warning-emphasis">{{ $u->days_until_expiry }} hari</td>
                                    <td class="text-end">
                                        <a href="{{ route('inventory.mutations.create', ['unit_id' => $u->id]) }}" class="btn btn-dc-secondary btn-sm">
                                            Prioritaskan Keluar
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</section>
@endsection

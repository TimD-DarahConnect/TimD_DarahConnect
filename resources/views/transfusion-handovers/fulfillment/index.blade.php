@extends('layouts.app')

@section('title', 'Pemenuhan Permohonan & Penutupan Kasus Otomatis')

@section('content')
<section class="py-4 py-lg-5">
    <div class="container">
        <!-- Header -->
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb mb-0 dc-caption">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('handovers.bast.index') }}" class="text-decoration-none text-secondary">Serah Terima BAST</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Pemenuhan &amp; Penutupan Kasus</li>
                    </ol>
                </nav>
                <div class="dc-eyebrow">Siklus Penyelesaian Permohonan Darah</div>
                <h1 class="dc-title-1 mt-1 mb-1">Pemenuhan Kantong &amp; Auto-Close Permohonan</h1>
                <p class="dc-caption mb-0">
                    Sinkronisasi otomatis jumlah kantong terserahterimakan melalui BAST (parsial vs penuh) dan penutupan siklus permohonan (<em>Fulfilled</em> / <em>Expired</em>).
                    @if ($facility)
                        <span class="fw-semibold text-dark">&middot; {{ $facility->name }}</span>
                    @endif
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('handovers.bast.index') }}" class="btn btn-dc-secondary">
                    <i class="bi bi-file-earmark-check"></i>
                    Daftar BAST
                </a>
                @if ($isStaff)
                    <form action="{{ route('handovers.fulfillment.sweep') }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-dc-primary">
                            <i class="bi bi-arrow-repeat"></i>
                            Sinkronkan &amp; Evaluasi Auto-Close
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <!-- 4 Lifecycle KPI Cards -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Permohonan Aktif</div>
                    <div class="dc-title-1 dc-tabular text-primary mt-1 mb-0">{{ $summary['active'] }}</div>
                    <div class="dc-caption mt-1">Sedang dalam proses pemenuhan</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Terpenuhi Parsial</div>
                    <div class="dc-title-1 dc-tabular text-warning-emphasis mt-1 mb-0">{{ $summary['partial'] }}</div>
                    <div class="dc-caption mt-1">Sebagian kantong sudah BAST</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Ditutup Terpenuhi Penuh</div>
                    <div class="dc-title-1 dc-tabular text-success mt-1 mb-0">{{ $summary['fulfilled'] }}</div>
                    <div class="dc-caption mt-1">Target kantong 100% tercapai</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Ditutup Kedaluwarsa</div>
                    <div class="dc-title-1 dc-tabular text-secondary mt-1 mb-0">{{ $summary['expired'] }}</div>
                    <div class="dc-caption mt-1">Melewati batas masa aktif</div>
                </div>
            </div>
        </div>

        <!-- Filter & Request Fulfillment Board -->
        <div class="dc-card p-4">
            <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-3">
                <div>
                    <div class="dc-eyebrow">Pemantauan Progres Kasus</div>
                    <h2 class="dc-title-3 mb-0 mt-1">Daftar Status Pemenuhan Permohonan Darah</h2>
                </div>

                <form action="{{ route('handovers.fulfillment.index') }}" method="GET" class="d-flex flex-wrap gap-2">
                    <input
                        type="text"
                        name="q"
                        value="{{ $search }}"
                        class="form-control form-control-sm"
                        style="min-width: 14rem;"
                        placeholder="Cari kode permohonan, pasien..."
                    >
                    <select name="status" class="form-select form-select-sm" style="width: auto;">
                        <option value="all">Semua Status</option>
                        <option value="active" @selected($statusFilter === 'active')>Aktif</option>
                        <option value="fulfilled" @selected($statusFilter === 'fulfilled')>Terpenuhi (Fulfilled)</option>
                        <option value="expired" @selected($statusFilter === 'expired')>Kedaluwarsa (Expired)</option>
                    </select>
                    <button type="submit" class="btn btn-dc-secondary btn-sm">
                        <i class="bi bi-funnel"></i> Filter
                    </button>
                    @if ($search !== '' || $statusFilter !== 'all')
                        <a href="{{ route('handovers.fulfillment.index') }}" class="btn btn-dc-soft btn-sm">Reset</a>
                    @endif
                </form>
            </div>

            @if ($requests->isEmpty())
                <div class="text-center py-5 text-secondary">
                    <i class="bi bi-clipboard2-check fs-1 d-block mb-2 opacity-50"></i>
                    <div class="fw-semibold text-dark">Belum ada data permohonan darah pada status ini.</div>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light small text-secondary">
                            <tr>
                                <th>Kode &amp; Pasien</th>
                                <th>Gol. &amp; Komponen</th>
                                <th style="width: 28%;">Progres Pemenuhan BAST</th>
                                <th>Status Siklus</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @foreach ($requests as $req)
                                @php
                                    $tl = $timelines[$req->id];
                                    $barClass = $tl['stage'] === 'full' ? 'bg-success' : ($tl['stage'] === 'partial' ? 'bg-warning' : 'bg-secondary');
                                @endphp
                                <tr>
                                    <td>
                                        <div class="fw-bold dc-tabular text-dark">{{ $req->request_code }}</div>
                                        <div class="fw-semibold text-dark">{{ $req->patient_name }}</div>
                                        <div class="dc-caption">{{ $req->facility?->name }}</div>
                                    </td>
                                    <td class="dc-tabular">
                                        <span class="badge rounded-pill bg-danger-subtle text-danger fw-bold">{{ $req->blood_group_label }}</span>
                                        <strong class="ms-1">{{ $req->component_type->value }}</strong>
                                        @if ($tl['is_overdue'])
                                            <div class="dc-caption text-danger fw-semibold mt-1">
                                                <i class="bi bi-alarm-fill"></i> Melewati batas aktif
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-flex justify-content-between dc-tabular mb-1">
                                            <span class="fw-semibold text-dark">{{ $tl['bags_fulfilled'] }} / {{ $tl['bags_needed'] }} kantong</span>
                                            <span class="text-secondary">{{ number_format($tl['progress_pct'], 0) }}%</span>
                                        </div>
                                        <div class="progress mb-1" style="height: 8px;">
                                            <div class="progress-bar {{ $barClass }}" role="progressbar" style="width: {{ min(100, $tl['progress_pct']) }}%"></div>
                                        </div>
                                        <span class="dc-caption">{{ $tl['stage_label'] }}</span>
                                    </td>
                                    <td>
                                        <span class="dc-pill {{ $req->status->pillClass() }}">
                                            {{ $req->status->label() }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <a href="{{ route('handovers.fulfillment.show', $req) }}" class="btn btn-dc-secondary btn-sm">
                                                Timeline
                                            </a>
                                            @if ($isStaff && $req->status === \App\Enums\BloodRequestStatus::ACTIVE)
                                                <form action="{{ route('handovers.fulfillment.sync', $req) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-dc-soft btn-sm" title="Sinkronkan Pemenuhan & Auto-Close">
                                                        <i class="bi bi-arrow-repeat"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($requests->hasPages())
                    <div class="mt-3 pt-3 border-top">
                        {{ $requests->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</section>
@endsection

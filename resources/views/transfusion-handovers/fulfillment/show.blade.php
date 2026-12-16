@extends('layouts.app')

@section('title', 'Timeline Pemenuhan ' . $bloodRequest->request_code)

@section('content')
<section class="py-4 py-lg-5">
    <div class="container" style="max-width: 64rem;">
        <!-- Header -->
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb mb-0 dc-caption">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('handovers.fulfillment.index') }}" class="text-decoration-none text-secondary">Pemenuhan Permohonan</a></li>
                        <li class="breadcrumb-item active dc-tabular" aria-current="page">{{ $bloodRequest->request_code }}</li>
                    </ol>
                </nav>
                <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                    <span class="dc-pill {{ $bloodRequest->status->pillClass() }}">
                        {{ $bloodRequest->status->label() }}
                    </span>
                    <span class="dc-pill {{ $timeline['stage_pill_class'] }}">
                        {{ $timeline['stage_label'] }}
                    </span>
                </div>
                <h1 class="dc-title-1 dc-tabular mt-1 mb-0">{{ $bloodRequest->request_code }} — {{ $bloodRequest->patient_name }}</h1>
            </div>

            <div class="d-flex flex-wrap gap-2">
                @if ($isStaff && $bloodRequest->status === \App\Enums\BloodRequestStatus::ACTIVE)
                    <form action="{{ route('handovers.fulfillment.sync', $bloodRequest) }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-dc-primary">
                            <i class="bi bi-arrow-repeat"></i>
                            Sinkronkan Status Sekarang
                        </button>
                    </form>
                @endif
                <a href="{{ route('handovers.fulfillment.index') }}" class="btn btn-dc-secondary">
                    <i class="bi bi-arrow-left"></i>
                    Kembali
                </a>
            </div>
        </div>

        <!-- Progress Banner -->
        <div class="dc-card p-4 mb-4">
            <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 mb-2">
                <div>
                    <div class="dc-eyebrow">Progres Pemenuhan Kantong Darah</div>
                    <div class="fw-bold fs-4 dc-tabular text-dark">
                        {{ $timeline['bags_fulfilled'] }} dari {{ $timeline['bags_needed'] }} Kantong
                        <span class="fs-6 fw-normal text-secondary">({{ number_format($timeline['progress_pct'], 0) }}%)</span>
                    </div>
                </div>
                <div class="text-sm-end small">
                    <div class="text-secondary">Golongan &amp; Komponen: <strong class="text-danger">{{ $bloodRequest->blood_group_label }} {{ $bloodRequest->component_type->value }}</strong></div>
                    @if ($bloodRequest->expires_at)
                        <div class="dc-caption dc-tabular {{ $timeline['is_overdue'] ? 'text-danger fw-bold' : '' }}">
                            Batas Masa Aktif: {{ $bloodRequest->expires_at->translatedFormat('d M Y, H:i') }} WIB
                        </div>
                    @endif
                </div>
            </div>
            <div class="progress" style="height: 12px;">
                <div
                    class="progress-bar {{ $timeline['stage'] === 'full' ? 'bg-success' : ($timeline['stage'] === 'partial' ? 'bg-warning' : 'bg-secondary') }}"
                    role="progressbar"
                    style="width: {{ min(100, $timeline['progress_pct']) }}%"
                ></div>
            </div>
        </div>

        <div class="row g-4 align-items-start">
            <!-- Left: Chronological Lifecycle Timeline -->
            <div class="col-lg-7">
                <div class="dc-card p-4">
                    <div class="dc-eyebrow mb-3">Linimasa Siklus Permohonan &amp; Serah Terima</div>
                    <div class="vstack gap-3">
                        @foreach ($timeline['milestones'] as $ms)
                            @php
                                $icon = match ($ms['tone']) {
                                    'success' => 'bi-check-circle-fill text-success',
                                    'warning' => 'bi-hourglass-split text-warning-emphasis',
                                    'danger' => 'bi-x-octagon-fill text-danger',
                                    default => 'bi-circle text-muted',
                                };
                            @endphp
                            <div class="d-flex align-items-start gap-3 pb-3 border-bottom">
                                <i class="bi {{ $icon }} fs-5 mt-1"></i>
                                <div class="flex-grow-1">
                                    <div class="d-flex flex-wrap justify-content-between gap-2">
                                        <span class="fw-bold small text-dark">{{ $ms['title'] }}</span>
                                        @if ($ms['timestamp'])
                                            <span class="dc-caption dc-tabular">{{ $ms['timestamp']->translatedFormat('d M Y, H:i') }} WIB</span>
                                        @endif
                                    </div>
                                    <div class="dc-caption mt-1">{{ $ms['detail'] }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Right: Linked Official BAST Handovers -->
            <div class="col-lg-5">
                <div class="dc-card p-4">
                    <div class="dc-eyebrow mb-3">Dokumen BAST Terkait ({{ $timeline['handovers']->count() }})</div>
                    @if ($timeline['handovers']->isEmpty())
                        <div class="p-3 rounded-4 bg-light small text-secondary">
                            Belum ada dokumen BAST yang diterbitkan untuk permohonan ini.
                        </div>
                    @else
                        <div class="vstack gap-2">
                            @foreach ($timeline['handovers'] as $bast)
                                <div class="p-3 rounded-4 border bg-light small">
                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                        <strong class="dc-tabular text-dark">{{ $bast->bast_number }}</strong>
                                        <span class="dc-pill {{ $bast->status->pillClass() }}">{{ $bast->status->label() }}</span>
                                    </div>
                                    <div class="dc-caption dc-tabular">
                                        Kantong: <strong>{{ $bast->bloodUnit?->bag_barcode }}</strong> &middot; Penerima: {{ $bast->recipient_name }}
                                    </div>
                                    <div class="d-flex gap-2 mt-2">
                                        <a href="{{ route('handovers.bast.show', $bast) }}" class="btn btn-dc-secondary btn-sm">Detail BAST</a>
                                        <a href="{{ route('handovers.bast.pdf', $bast) }}" class="btn btn-dc-soft btn-sm">
                                            <i class="bi bi-file-earmark-pdf-fill text-danger"></i> PDF
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

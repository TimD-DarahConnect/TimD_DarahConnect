@extends('layouts.app')

@section('title', 'Laporan Crossmatch ' . $crossmatch->crossmatch_code)

@section('content')
<section class="py-4 py-lg-5">
    <div class="container" style="max-width: 64rem;">
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb mb-0 dc-caption">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('handovers.crossmatches.index') }}" class="text-decoration-none text-secondary">Uji Crossmatch</a></li>
                        <li class="breadcrumb-item active dc-tabular" aria-current="page">{{ $crossmatch->crossmatch_code }}</li>
                    </ol>
                </nav>
                <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                    <span class="dc-pill {{ $crossmatch->result->pillClass() }}">
                        <i class="bi {{ $crossmatch->result->icon() }}"></i>
                        {{ $crossmatch->result->label() }}
                    </span>
                    <span class="dc-caption dc-tabular">Kode: <strong>{{ $crossmatch->crossmatch_code }}</strong></span>
                </div>
                <h1 class="dc-title-1 mt-1 mb-0">Laporan Hasil Uji Silang Serasi</h1>
            </div>

            <div class="d-flex flex-wrap gap-2">
                @if ($crossmatch->isCompatible() && Route::has('handovers.bast.create') && ! $crossmatch->hasBastHandover())
                    <a href="{{ route('handovers.bast.create', ['crossmatch_id' => $crossmatch->id]) }}" class="btn btn-dc-primary">
                        <i class="bi bi-file-earmark-check"></i>
                        Terbitkan BAST Digital
                    </a>
                @endif
                <a href="{{ route('handovers.crossmatches.index') }}" class="btn btn-dc-secondary">
                    <i class="bi bi-arrow-left"></i>
                    Kembali ke Daftar
                </a>
            </div>
        </div>

        @if (! $crossmatch->isCompatible() && ! empty($crossmatch->evaluation_reasons))
            <div class="dc-card p-4 mb-4 border-danger border-opacity-50 bg-danger-subtle bg-opacity-25">
                <div class="d-flex align-items-start gap-3">
                    <i class="bi bi-shield-exclamation text-danger fs-4"></i>
                    <div>
                        <div class="dc-eyebrow text-danger">Peringatan Keselamatan Transfusi</div>
                        <ul class="mb-0 ps-3 small text-dark mt-1">
                            @foreach ($crossmatch->evaluation_reasons as $reason)
                                <li>{{ $reason }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <div class="row g-4 align-items-start">
            <div class="col-lg-8">
                <!-- Patient vs Donor Bag Match Header -->
                <div class="dc-card p-4 p-md-5 mb-4">
                    <div class="row g-3 pb-4 mb-4 border-bottom">
                        <div class="col-md-6">
                            <div class="p-3 rounded-4 bg-light border h-100">
                                <div class="dc-eyebrow mb-2">Resipien (Pasien)</div>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="dc-blood-badge">{{ $crossmatch->bloodRequest?->blood_group_label }}</span>
                                    <div>
                                        <div class="fw-bold text-dark">{{ $crossmatch->bloodRequest?->patient_name }}</div>
                                        <div class="dc-caption dc-tabular">
                                            {{ $crossmatch->bloodRequest?->request_code }} &middot; {{ $crossmatch->bloodRequest?->component_type?->value }}
                                        </div>
                                        <div class="dc-caption">Sampel: <strong>{{ $crossmatch->patient_sample_code }}</strong></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="p-3 rounded-4 bg-light border h-100">
                                <div class="dc-eyebrow mb-2">Kantong Darah Donor</div>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="dc-blood-badge">{{ $crossmatch->bloodUnit?->blood_group_label }}</span>
                                    <div>
                                        <div class="fw-bold text-dark dc-tabular">{{ $crossmatch->bloodUnit?->bag_barcode }}</div>
                                        <div class="dc-caption dc-tabular">
                                            {{ $crossmatch->bloodUnit?->component_type?->value }} &middot; {{ $crossmatch->bloodUnit?->volume_ml }} ml
                                        </div>
                                        <div class="dc-caption">Status: <strong>{{ $crossmatch->bloodUnit?->status?->label() }}</strong></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="dc-eyebrow mb-3">Hasil Pembacaan 4 Parameter Serologi</div>
                    <div class="row g-3 small dc-tabular">
                        @foreach ([
                            ['label' => 'Fase Mayor (Serum Pasien + Sel Donor)', 'value' => $crossmatch->major_phase, 'critical' => true],
                            ['label' => 'Fase Minor (Sel Pasien + Plasma Donor)', 'value' => $crossmatch->minor_phase, 'critical' => false],
                            ['label' => 'Auto-Control (Serum + Sel Pasien)', 'value' => $crossmatch->auto_control, 'critical' => true],
                            ['label' => 'Direct Antiglobulin Test (DCT)', 'value' => $crossmatch->direct_coombs, 'critical' => false],
                        ] as $phase)
                            @php($ok = $phase['value'] === 'negative')
                            <div class="col-md-6">
                                <div class="p-3 rounded-4 border {{ $ok ? 'bg-white' : 'bg-danger-subtle bg-opacity-25 border-danger-subtle' }}">
                                    <div class="dc-caption">{{ $phase['label'] }}</div>
                                    <div class="fw-bold mt-1 {{ $ok ? 'text-success' : 'text-danger' }}">
                                        <i class="bi {{ $ok ? 'bi-check-circle-fill' : 'bi-x-circle-fill' }} me-1"></i>
                                        {{ strtoupper($phase['value']) }}
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if ($crossmatch->lab_notes)
                        <div class="p-3 rounded-4 bg-light border mt-4">
                            <div class="dc-caption fw-semibold text-dark mb-1">Catatan Analis Laboratorium:</div>
                            <div class="small text-secondary">{{ $crossmatch->lab_notes }}</div>
                        </div>
                    @endif
                </div>
            </div>

            <div class="col-lg-4">
                <div class="dc-card p-4 mb-4">
                    <div class="dc-eyebrow mb-3">Audit Laboratorium</div>
                    <div class="vstack gap-3 small">
                        <div>
                            <div class="dc-caption">Fasilitas Pelaksana</div>
                            <div class="fw-semibold text-dark">{{ $crossmatch->facility?->name }}</div>
                        </div>
                        <div>
                            <div class="dc-caption">Analis / Petugas Penguji</div>
                            <div class="fw-semibold text-dark">{{ $crossmatch->tester?->name }}</div>
                        </div>
                        <div>
                            <div class="dc-caption">Metode Pengujian</div>
                            <div class="fw-semibold text-dark">{{ $crossmatch->test_method_label }}</div>
                        </div>
                        <div>
                            <div class="dc-caption">Kompatibilitas Biologis ABO/Rh</div>
                            <div class="fw-semibold {{ $crossmatch->abo_rh_compatible ? 'text-success' : 'text-danger' }}">
                                {{ $crossmatch->abo_rh_compatible ? 'Sesuai Aturan Transfusi' : 'Tidak Kompatibel' }}
                            </div>
                        </div>
                        <div>
                            <div class="dc-caption">Waktu Uji Selesai</div>
                            <div class="fw-semibold text-dark dc-tabular">{{ $crossmatch->tested_at->translatedFormat('d M Y, H:i') }} WIB</div>
                        </div>
                    </div>
                </div>

                <div class="dc-card p-4">
                    <div class="dc-eyebrow mb-2">Status Serah Terima</div>
                    @if ($crossmatch->isCompatible())
                        <p class="dc-caption mb-3">
                            Kantong darah telah <strong>direservasi</strong> secara atomik untuk pasien ini dan siap diterbitkan Berita Acara Serah Terima (BAST) digital.
                        </p>
                        @if (Route::has('handovers.bast.create') && ! $crossmatch->hasBastHandover())
                            <a href="{{ route('handovers.bast.create', ['crossmatch_id' => $crossmatch->id]) }}" class="btn btn-dc-primary w-100">
                                <i class="bi bi-file-earmark-check"></i>
                                Terbitkan BAST Digital
                            </a>
                        @else
                            <span class="dc-pill dc-pill-success w-100 justify-content-center py-2">
                                <i class="bi bi-check2-circle"></i> Siap Penerbitan BAST
                            </span>
                        @endif
                    @else
                        <p class="dc-caption mb-0">
                            Kantong <strong>tidak diizinkan</strong> untuk diserahterimakan kepada pasien ini. Pilih kantong donor kompatibel lain untuk uji silang ulang.
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@extends('layouts.app')

@section('title', 'Pemeriksaan Fisik Pra-Donor UDD')

@section('content')
<section class="py-4 py-lg-5">
    <div class="container">
        <!-- Header -->
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb mb-0 dc-caption">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Pemeriksaan Fisik Pra-Donor</li>
                    </ol>
                </nav>
                <div class="dc-eyebrow">Pelayanan Klinis UDD PMI</div>
                <h1 class="dc-title-1 mt-1 mb-1">Pemeriksaan Fisik Pra-Donor</h1>
                <p class="dc-caption mb-0">
                    Validasi tensi darah, kadar Hemoglobin (Hb), berat badan, suhu, dan denyut nadi di loket kesehatan sebelum pendonor masuk ruang flebotomi.
                    @if ($facility)
                        <span class="fw-semibold text-dark">&middot; {{ $facility->name }}</span>
                    @endif
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                @if (Route::has('clinical.donations.index'))
                    <a href="{{ route('clinical.donations.index') }}" class="btn btn-dc-secondary">
                        <i class="bi bi-droplet-half"></i>
                        Flebotomi &amp; Barcode
                    </a>
                @endif
                @if (Route::has('clinical.screenings.index'))
                    <a href="{{ route('clinical.screenings.index') }}" class="btn btn-dc-secondary">
                        <i class="bi bi-virus2"></i>
                        Lab IMLTD
                    </a>
                @endif
                <a href="{{ route('clinical.examinations.create') }}" class="btn btn-dc-primary">
                    <i class="bi bi-plus-lg"></i>
                    Catat Pemeriksaan Baru
                </a>
            </div>
        </div>

        <!-- Fast-Track QR / Ticket Check-In Card -->
        <div class="dc-card p-4 mb-4">
            <div class="row g-3 align-items-center">
                <div class="col-lg-5">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-4 bg-danger-subtle text-danger d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 3rem; height: 3rem;">
                            <i class="bi bi-qr-code-scan fs-4"></i>
                        </div>
                        <div>
                            <div class="dc-eyebrow">Fast-Track Check-In Loket</div>
                            <h2 class="dc-title-3 mb-0 mt-1">Pindai QR Tiket atau Input Kode</h2>
                            <div class="dc-caption">Mendukung kode tiket booking (`DC-BKG-...`), payload QR JSON, atau komitmen darurat (`DC-PLG-...`).</div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7">
                    <form action="{{ route('clinical.examinations.lookup') }}" method="POST" id="ticketLookupForm" class="d-flex flex-column flex-sm-row gap-2">
                        @csrf
                        <input
                            type="text"
                            name="lookup_code"
                            id="lookup_code"
                            value="{{ old('lookup_code') }}"
                            class="form-control dc-tabular @error('lookup_code') is-invalid @enderror"
                            placeholder="Tempel hasil scan QR atau ketik DC-BKG-SEED01..."
                            required
                        >
                        <button type="button" id="toggleQrScannerBtn" class="btn btn-dc-secondary flex-shrink-0">
                            <i class="bi bi-camera-video"></i>
                            Kamera QR
                        </button>
                        <button type="submit" class="btn btn-dc-primary flex-shrink-0">
                            <i class="bi bi-search"></i>
                            Cari &amp; Periksa
                        </button>
                    </form>
                    @error('lookup_code')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <!-- Collapsible HTML5-QRCode Scanner Stage -->
            <div id="qrScannerContainer" class="d-none mt-3 pt-3 border-top">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="small fw-semibold text-dark">
                        <i class="bi bi-camera-fill text-danger me-1"></i>Arahkan QR Tiket Booking Pendonor ke Kamera
                    </span>
                    <button type="button" id="closeQrScannerBtn" class="btn btn-dc-soft btn-sm">
                        <i class="bi bi-x-lg"></i> Tutup Kamera
                    </button>
                </div>
                <div id="qrReaderBox" class="rounded-4 overflow-hidden border bg-light mx-auto" style="max-width: 24rem;"></div>
                <div id="qrScannerStatus" class="dc-caption text-center mt-2">Menunggu izin kamera peramban...</div>
            </div>
        </div>

        <!-- Summary KPI Row -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Total Diperiksa</div>
                    <div class="dc-title-1 dc-tabular mt-1 mb-0">{{ $summary['total'] }}</div>
                    <div class="dc-caption mt-1">Rekam pemeriksaan fisik</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Lolos Layak Flebotomi</div>
                    <div class="dc-title-1 dc-tabular text-success mt-1 mb-0">{{ $summary['eligible'] }}</div>
                    <div class="dc-caption mt-1">Memenuhi seluruh ambang PMI</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Ditunda / Tidak Layak</div>
                    <div class="dc-title-1 dc-tabular text-warning-emphasis mt-1 mb-0">{{ $summary['deferred'] }}</div>
                    <div class="dc-caption mt-1">Gagal tensi, Hb, BB, atau jeda</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="dc-card p-3 p-md-4 h-100">
                    <div class="dc-caption">Rasio Kelulusan Fisik</div>
                    <div class="dc-title-1 dc-tabular text-danger mt-1 mb-0">{{ number_format($summary['pass_rate'], 1) }}%</div>
                    <div class="dc-caption mt-1">Dari total pendonor hadir</div>
                </div>
            </div>
        </div>

        <div class="row g-4 align-items-start">
            <!-- Left Column: Ready Check-In Queue (Bookings & Emergency Pledges) -->
            <div class="col-lg-4">
                <div class="dc-card p-4 mb-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div>
                            <div class="dc-eyebrow">Antrean Reservasi Aktif</div>
                            <h2 class="dc-title-3 mb-0 mt-1">Tiket Booking Siap Periksa</h2>
                        </div>
                        <span class="dc-pill dc-pill-neutral dc-tabular">{{ $readyBookings->count() }}</span>
                    </div>

                    <div class="vstack gap-2">
                        @forelse ($readyBookings as $booking)
                            <div class="p-3 rounded-4 border bg-light">
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                    <span class="fw-semibold small text-dark text-truncate">{{ $booking->donor?->name }}</span>
                                    @if ($booking->donor?->blood_group_label)
                                        <span class="badge text-bg-danger dc-tabular">{{ $booking->donor->blood_group_label }}</span>
                                    @endif
                                </div>
                                <div class="dc-caption dc-tabular mb-2">
                                    <strong>{{ $booking->booking_code }}</strong> &middot; {{ $booking->session?->session_label ?? 'Sesi UDD' }}
                                </div>
                                <a href="{{ route('clinical.examinations.create', ['booking_id' => $booking->id]) }}" class="btn btn-dc-secondary btn-sm w-100 dc-pressable">
                                    <i class="bi bi-activity text-danger"></i>
                                    Periksa Fisik Sekarang
                                </a>
                            </div>
                        @empty
                            <div class="p-3 rounded-4 border bg-light text-center dc-caption">
                                Belum ada tiket booking aktif yang menunggu di loket kesehatan.
                            </div>
                        @endforelse
                    </div>
                </div>

                @if ($readyCommitments->isNotEmpty())
                    <div class="dc-card p-4">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div>
                                <div class="dc-eyebrow">Respons Darurat Pasien</div>
                                <h2 class="dc-title-3 mb-0 mt-1">Komitmen Pendonor Siaga</h2>
                            </div>
                            <span class="dc-pill dc-pill-critical dc-tabular">{{ $readyCommitments->count() }}</span>
                        </div>

                        <div class="vstack gap-2">
                            @foreach ($readyCommitments as $pledge)
                                <div class="p-3 rounded-4 border bg-light">
                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                        <span class="fw-semibold small text-dark text-truncate">{{ $pledge->donor?->name }}</span>
                                        <span class="dc-pill {{ $pledge->status->pillClass() }} py-0 px-2" style="font-size: 0.7rem;">
                                            {{ $pledge->status->label() }}
                                        </span>
                                    </div>
                                    <div class="dc-caption dc-tabular mb-2">
                                        {{ $pledge->pledge_code }} &middot; {{ $pledge->bloodRequest?->blood_group_label }} {{ $pledge->bloodRequest?->component_type?->value }}
                                    </div>
                                    <a href="{{ route('clinical.examinations.create', ['commitment_id' => $pledge->id]) }}" class="btn btn-dc-secondary btn-sm w-100 dc-pressable">
                                        <i class="bi bi-heart-pulse text-danger"></i>
                                        Periksa Pendonor Darurat
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <!-- Right Column: Examination History Log -->
            <div class="col-lg-8">
                <div class="dc-card p-4">
                    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
                        <div>
                            <div class="dc-eyebrow">Rekam Pemeriksaan Lokasi</div>
                            <h2 class="dc-title-3 mb-0 mt-1">Daftar Hasil Pemeriksaan Fisik</h2>
                        </div>

                        <form method="GET" action="{{ route('clinical.examinations.index') }}" class="d-flex flex-wrap gap-2">
                            <input type="hidden" name="status" value="{{ $statusFilter }}">
                            <input
                                type="search"
                                name="q"
                                value="{{ $search }}"
                                class="form-control form-control-sm"
                                style="width: 13.5rem;"
                                placeholder="Cari kode / nama pendonor..."
                            >
                            <button type="submit" class="btn btn-dc-secondary btn-sm">Cari</button>
                        </form>
                    </div>

                    <!-- Filter Pills -->
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        @foreach ([
                            'all' => 'Semua Hasil',
                            'eligible' => 'Lolos Flebotomi',
                            'deferred' => 'Ditunda / Tidak Layak',
                        ] as $key => $label)
                            <a
                                href="{{ route('clinical.examinations.index', ['status' => $key, 'q' => $search ?: null]) }}"
                                class="btn btn-sm {{ $statusFilter === $key ? 'btn-dc-primary' : 'btn-dc-secondary' }}"
                            >
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>

                    <div class="vstack gap-3">
                        @forelse ($examinations as $exam)
                            <div class="p-3 p-md-4 rounded-4 border bg-white">
                                <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                                    <div class="d-flex align-items-start gap-3">
                                        <span class="dc-blood-badge flex-shrink-0">
                                            {{ $exam->donor?->blood_group_label ?: '--' }}
                                        </span>
                                        <div>
                                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                                <span class="fw-bold text-dark">{{ $exam->donor?->name }}</span>
                                                <span class="dc-pill {{ $exam->eligibility_status->pillClass() }}">
                                                    <i class="bi {{ $exam->eligibility_status->icon() }}"></i>
                                                    {{ $exam->eligibility_status->label() }}
                                                </span>
                                            </div>

                                            <div class="dc-caption dc-tabular mb-2">
                                                <strong>{{ $exam->exam_code }}</strong>
                                                &middot; {{ $exam->checkin_channel_label }}
                                                &middot; {{ $exam->examined_at->translatedFormat('d M Y, H:i') }} WIB
                                            </div>

                                            <div class="d-flex flex-wrap gap-2 small dc-tabular">
                                                <span class="badge rounded-pill text-bg-light border text-dark">
                                                    Tensi: <strong>{{ $exam->blood_pressure_label }}</strong>
                                                </span>
                                                <span class="badge rounded-pill text-bg-light border text-dark">
                                                    Hb: <strong>{{ number_format($exam->hemoglobin_level, 1) }} g/dL</strong>
                                                </span>
                                                <span class="badge rounded-pill text-bg-light border text-dark">
                                                    BB: <strong>{{ number_format($exam->weight_kg, 1) }} kg</strong>
                                                </span>
                                                <span class="badge rounded-pill text-bg-light border text-dark">
                                                    Suhu: <strong>{{ number_format($exam->body_temperature_c, 1) }} °C</strong>
                                                </span>
                                                @if ($exam->recommended_bag_volume_ml)
                                                    <span class="badge rounded-pill bg-success-subtle text-success-emphasis">
                                                        Kantong {{ $exam->recommended_bag_volume_ml }} ml
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    <div class="d-flex flex-wrap gap-2 flex-shrink-0">
                                        <a href="{{ route('clinical.examinations.show', $exam) }}" class="btn btn-dc-secondary btn-sm">
                                            Rincian
                                        </a>
                                        @if ($exam->isEligible() && Route::has('clinical.donations.create') && ! $exam->hasPhlebotomyRecord())
                                            <a href="{{ route('clinical.donations.create', ['examination_id' => $exam->id]) }}" class="btn btn-dc-primary btn-sm">
                                                <i class="bi bi-droplet-half"></i>
                                                Flebotomi
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="p-5 text-center rounded-4 border bg-light">
                                <i class="bi bi-clipboard2-pulse text-secondary fs-2 d-block mb-2"></i>
                                <div class="fw-semibold text-dark">Belum ada data pemeriksaan fisik yang cocok</div>
                                <p class="dc-caption mb-3">Mulai dengan memindai QR tiket booking pendonor atau catat pemeriksaan baru secara manual.</p>
                                <a href="{{ route('clinical.examinations.create') }}" class="btn btn-dc-primary btn-sm">
                                    Catat Pemeriksaan Pertama
                                </a>
                            </div>
                        @endforelse
                    </div>

                    @if ($examinations->hasPages())
                        <div class="mt-4">
                            {{ $examinations->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js" defer></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const toggleBtn = document.getElementById('toggleQrScannerBtn');
    const closeBtn = document.getElementById('closeQrScannerBtn');
    const container = document.getElementById('qrScannerContainer');
    const statusEl = document.getElementById('qrScannerStatus');
    const lookupInput = document.getElementById('lookup_code');
    const lookupForm = document.getElementById('ticketLookupForm');
    let qrScanner = null;

    const stopScanner = async () => {
        if (qrScanner) {
            try {
                await qrScanner.stop();
                await qrScanner.clear();
            } catch (_) {}
            qrScanner = null;
        }
        container?.classList.add('d-none');
    };

    toggleBtn?.addEventListener('click', async () => {
        if (!container) return;
        if (!container.classList.contains('d-none')) {
            await stopScanner();
            return;
        }

        container.classList.remove('d-none');

        if (typeof window.Html5Qrcode === 'undefined') {
            if (statusEl) {
                statusEl.textContent = 'Pustaka kamera QR sedang tidak tersedia (offline). Silakan ketik kode tiket booking secara manual.';
            }
            return;
        }

        try {
            if (statusEl) statusEl.textContent = 'Mengaktifkan kamera pemindai QR...';
            qrScanner = new window.Html5Qrcode('qrReaderBox');
            await qrScanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 220, height: 220 } },
                async (decodedText) => {
                    if (lookupInput) lookupInput.value = decodedText;
                    await stopScanner();
                    lookupForm?.submit();
                },
                () => {}
            );
            if (statusEl) statusEl.textContent = 'Kamera aktif — arahkan QR tiket booking pendonor ke kotak pindai.';
        } catch (err) {
            if (statusEl) {
                statusEl.textContent = 'Kamera tidak dapat diakses pada perangkat ini. Gunakan kolom input kode tiket di atas.';
            }
        }
    });

    closeBtn?.addEventListener('click', stopScanner);
});
</script>
@endpush

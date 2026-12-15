@extends('layouts.app')

@section('title', 'Terbitkan BAST Kantong Darah Digital')

@section('content')
@php
    $activeCrossmatchId = old('crossmatch_test_id', $selectedCrossmatch?->id);
    $defaultRecipient = old('recipient_name', $selectedCrossmatch?->bloodRequest?->requester?->name ?? '');
    $defaultPhone = old('recipient_phone', $selectedCrossmatch?->bloodRequest?->requester?->phone ?? '');
    $defaultTemp = old(
        'handover_temperature_c',
        $selectedCrossmatch?->bloodUnit ? number_format($selectedCrossmatch->bloodUnit->storage_temperature_c, 1) : '4.0'
    );
@endphp

<section class="py-4 py-lg-5">
    <div class="container" style="max-width: 58rem;">
        <!-- Header -->
        <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 mb-4">
            <div>
                <nav aria-label="breadcrumb" class="mb-1">
                    <ol class="breadcrumb mb-0 dc-caption">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none text-secondary">Ruang Kerja</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('handovers.bast.index') }}" class="text-decoration-none text-secondary">BAST Digital</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Terbitkan BAST</li>
                    </ol>
                </nav>
                <div class="dc-eyebrow">Berita Acara Serah Terima Transfusi</div>
                <h1 class="dc-title-1 mt-1 mb-0">Terbitkan BAST Kantong Darah Digital</h1>
            </div>

            <a href="{{ route('handovers.bast.index') }}" class="btn btn-dc-secondary">
                <i class="bi bi-arrow-left"></i>
                Kembali
            </a>
        </div>

        @if ($readyCrossmatches->isEmpty())
            <div class="dc-card p-4 p-md-5 text-center">
                <i class="bi bi-clipboard2-check text-danger fs-1 d-block mb-2"></i>
                <h2 class="dc-title-2 mb-2">Belum Ada Crossmatch Kompatibel Siap Serah</h2>
                <p class="text-secondary mb-4">
                    BAST hanya dapat diterbitkan untuk kantong darah yang telah lulus <strong>Uji Silang Serasi (Crossmatch)</strong> berstatus <strong>Kompatibel</strong>.
                </p>
                <a href="{{ route('handovers.crossmatches.create') }}" class="btn btn-dc-primary">
                    <i class="bi bi-plus-lg"></i>
                    Catat Uji Crossmatch Baru
                </a>
            </div>
        @else
            <form action="{{ route('handovers.bast.store') }}" method="POST" class="dc-card p-4 p-md-5">
                @csrf

                <!-- 1. Select Compatible Crossmatch -->
                <div class="mb-4 pb-4 border-bottom">
                    <div class="dc-eyebrow mb-2">1. Pilih Hasil Uji Crossmatch Kompatibel</div>
                    <label for="crossmatch_test_id" class="form-label fw-semibold">Pasangan Pasien &amp; Kantong Lolos Crossmatch <span class="text-danger">*</span></label>
                    <select
                        name="crossmatch_test_id"
                        id="crossmatch_test_id"
                        class="form-select @error('crossmatch_test_id') is-invalid @enderror"
                        required
                    >
                        <option value="">-- Pilih rekam crossmatch kompatibel --</option>
                        @foreach ($readyCrossmatches as $xm)
                            <option
                                value="{{ $xm->id }}"
                                data-recipient="{{ $xm->bloodRequest?->requester?->name ?? '' }}"
                                data-phone="{{ $xm->bloodRequest?->requester?->phone ?? '' }}"
                                data-temp="{{ $xm->bloodUnit ? number_format($xm->bloodUnit->storage_temperature_c, 1) : '4.0' }}"
                                @selected((string) $activeCrossmatchId === (string) $xm->id)
                            >
                                {{ $xm->crossmatch_code }} — Pasien {{ $xm->bloodRequest?->patient_name }} ({{ $xm->bloodRequest?->request_code }}) &larr; Kantong {{ $xm->bloodUnit?->bag_barcode }} ({{ $xm->bloodUnit?->blood_group_label }} {{ $xm->bloodUnit?->component_type?->value }})
                            </option>
                        @endforeach
                    </select>
                    @error('crossmatch_test_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- 2. Recipient Identity -->
                <div class="mb-4 pb-4 border-bottom">
                    <div class="dc-eyebrow mb-3">2. Identitas Pihak Penerima Kantong Darah</div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="recipient_name" class="form-label fw-semibold">Nama Lengkap Penerima <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                name="recipient_name"
                                id="recipient_name"
                                value="{{ $defaultRecipient }}"
                                class="form-control @error('recipient_name') is-invalid @enderror"
                                placeholder="Nama keluarga pasien atau perawat jaga"
                                required
                            >
                            @error('recipient_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="recipient_relationship" class="form-label fw-semibold">Status / Hubungan Penerima <span class="text-danger">*</span></label>
                            <select
                                name="recipient_relationship"
                                id="recipient_relationship"
                                class="form-select @error('recipient_relationship') is-invalid @enderror"
                                required
                            >
                                @foreach ($relationshipOptions as $val => $label)
                                    <option value="{{ $val }}" @selected(old('recipient_relationship', 'Keluarga Pasien') === $val)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('recipient_relationship')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="recipient_id_number" class="form-label fw-semibold">NIK / NIP / Nomor Identitas</label>
                            <input
                                type="text"
                                name="recipient_id_number"
                                id="recipient_id_number"
                                value="{{ old('recipient_id_number') }}"
                                class="form-control dc-tabular @error('recipient_id_number') is-invalid @enderror"
                                placeholder="Opsional (untuk arsip hukum RS)"
                            >
                            @error('recipient_id_number')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="recipient_phone" class="form-label fw-semibold">Nomor Telepon / WhatsApp Penerima</label>
                            <input
                                type="text"
                                name="recipient_phone"
                                id="recipient_phone"
                                value="{{ $defaultPhone }}"
                                class="form-control dc-tabular @error('recipient_phone') is-invalid @enderror"
                                placeholder="08xxxxxxxxxx"
                            >
                            @error('recipient_phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- 3. Cold-Chain & Visual Inspection Checklist -->
                <div class="mb-4">
                    <div class="dc-eyebrow mb-3">3. Inspeksi Fisik &amp; Tanda Tangan Serah Terima</div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="handover_temperature_c" class="form-label fw-semibold">Suhu Kantong Saat Serah (°C) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input
                                    type="number"
                                    step="0.1"
                                    name="handover_temperature_c"
                                    id="handover_temperature_c"
                                    value="{{ $defaultTemp }}"
                                    class="form-control dc-tabular @error('handover_temperature_c') is-invalid @enderror"
                                    required
                                >
                                <span class="input-group-text">°C</span>
                                @error('handover_temperature_c')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-8">
                            <label for="handover_notes" class="form-label fw-semibold">Catatan Klinis Serah Terima</label>
                            <textarea
                                name="handover_notes"
                                id="handover_notes"
                                rows="2"
                                class="form-control @error('handover_notes') is-invalid @enderror"
                                placeholder="Contoh: Diserahkan menggunakan coolbox darah menuju Ruang ICU Lantai 3."
                            >{{ old('handover_notes') }}</textarea>
                            @error('handover_notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <div class="p-3 rounded-4 bg-light border">
                                <div class="form-check mb-2">
                                    <input
                                        class="form-check-input @error('bag_visual_ok') is-invalid @enderror"
                                        type="checkbox"
                                        value="1"
                                        id="bag_visual_ok"
                                        name="bag_visual_ok"
                                        @checked(old('bag_visual_ok', '1') == '1')
                                        required
                                    >
                                    <label class="form-check-label fw-semibold small text-dark" for="bag_visual_ok">
                                        Saya memastikan kantong darah utuh, tidak bocor, tidak menggumpal, tidak hemolisis, dan label cocok dengan identitas pasien. <span class="text-danger">*</span>
                                    </label>
                                    @error('bag_visual_ok')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="form-check">
                                    <input
                                        class="form-check-input"
                                        type="checkbox"
                                        value="1"
                                        id="sign_immediately"
                                        name="sign_immediately"
                                        @checked(old('sign_immediately'))
                                    >
                                    <label class="form-check-label small text-secondary" for="sign_immediately">
                                        Penerima hadir langsung di loket BDRS &amp; menandatangani BAST sekarang (biarkan tidak dicentang jika ingin keluarga pasien menandatangani digital dari akun mereka).
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('handovers.bast.index') }}" class="btn btn-dc-secondary">Batal</a>
                    <button type="submit" class="btn btn-dc-primary">
                        <i class="bi bi-file-earmark-check-fill"></i>
                        Terbitkan BAST &amp; Generate PDF
                    </button>
                </div>
            </form>
        @endif
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const xmSelect = document.getElementById('crossmatch_test_id');
    const recInput = document.getElementById('recipient_name');
    const phoneInput = document.getElementById('recipient_phone');
    const tempInput = document.getElementById('handover_temperature_c');

    if (xmSelect) {
        xmSelect.addEventListener('change', function () {
            const opt = xmSelect.options[xmSelect.selectedIndex];
            if (!opt || !opt.value) return;
            const rec = opt.getAttribute('data-recipient');
            const phone = opt.getAttribute('data-phone');
            const temp = opt.getAttribute('data-temp');
            if (recInput && rec && recInput.value.trim() === '') recInput.value = rec;
            if (phoneInput && phone && phoneInput.value.trim() === '') phoneInput.value = phone;
            if (tempInput && temp) tempInput.value = temp;
        });
    }
});
</script>
@endpush

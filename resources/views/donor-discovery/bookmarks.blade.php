@extends('layouts.app')

@section('title', 'Permohonan Darah Tersimpan (Bookmark)')

@section('content')
<section class="py-4 py-lg-5">
    <div class="container">
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="dc-eyebrow">Bookmark Pendonor</span>
                    <span class="dc-pill dc-pill-neutral">
                        <i class="bi bi-geo-alt-fill text-danger"></i>
                        Titik Acuan: <strong>{{ $origin['label'] }}</strong>
                    </span>
                </div>
                <h1 class="dc-title-1 mb-1">Permohonan Darurat Tersimpan</h1>
                <p class="dc-caption mb-0">
                    Lihat kembali permohonan darah yang Anda simpan atau bagikan infonya kepada kerabat yang memiliki golongan darah cocok.
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('discovery.index') }}" class="btn btn-dc-secondary btn-sm">
                    <i class="bi bi-arrow-left"></i>
                    Kembali ke Direktori
                </a>
            </div>
        </div>

        @if ($bookmarks->isEmpty())
            <div class="dc-card p-5 text-center mx-auto" style="max-width: 40rem;">
                <div class="mx-auto mb-3 d-inline-flex align-items-center justify-content-center rounded-circle bg-light text-secondary" style="width: 3.75rem; height: 3.75rem;">
                    <i class="bi bi-bookmark-heart fs-3 text-danger"></i>
                </div>
                <h2 class="dc-title-2 mb-2">Belum Ada Permohonan yang Disimpan</h2>
                <p class="dc-caption mb-4">
                    Simpan permohonan darah darurat dari direktori atau halaman detail kasus agar mudah dibuka lagi dan dibagikan ke kerabat.
                </p>
                <a href="{{ route('discovery.index') }}" class="btn btn-dc-primary">
                    <i class="bi bi-search-heart"></i>
                    Jelajahi Permohonan Darurat
                </a>
            </div>
        @else
            <div class="row g-3">
                @foreach ($bookmarks as $bookmark)
                    @php
                        $item = $bookmark->bloodRequest;
                        $isExpired = $item->expires_at !== null && $item->expires_at->isPast();
                        $isActive = $item->status === \App\Enums\BloodRequestStatus::ACTIVE && ! $isExpired;
                        $compatibility = $item->getAttribute('compatibility_meta');
                        $shareUrl = route('discovery.show', $item);
                        $shareText = $item->getAttribute('share_text');
                    @endphp
                    <div class="col-12 col-lg-6">
                        <article class="dc-card p-4 h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="dc-blood-badge">{{ $item->blood_group_label }}</span>
                                        <div>
                                            <div class="d-flex flex-wrap align-items-center gap-2">
                                                <span class="dc-pill {{ $item->urgency_level->pillClass() }}">
                                                    {{ $item->urgency_level->label() }}
                                                </span>
                                                <span class="dc-pill {{ $item->status->pillClass() }}">
                                                    {{ $item->status->label() }}
                                                </span>
                                            </div>
                                            <h2 class="dc-title-3 mb-0 mt-1">{{ $item->facility?->name ?? 'Faskes Terverifikasi' }}</h2>
                                            <div class="dc-caption dc-tabular">
                                                {{ $item->request_code }} &middot; {{ $item->component_type->value }} &middot; {{ $item->getAttribute('distance_label') }}
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="p-3 rounded-3 bg-light border mb-3">
                                    <div class="d-flex justify-content-between small mb-1">
                                        <span class="text-secondary">Progres Pemenuhan</span>
                                        <strong class="dc-tabular text-dark">{{ $item->bags_fulfilled }}/{{ $item->bags_needed }} Kantong ({{ $item->fulfillment_percentage }}%)</strong>
                                    </div>
                                    <div class="progress" style="height: 0.45rem;">
                                        <div class="progress-bar bg-danger" style="width: {{ max(8, $item->fulfillment_percentage) }}%"></div>
                                    </div>
                                </div>

                                @if (is_array($compatibility))
                                    <div class="mb-3">
                                        <span class="dc-pill {{ $compatibility['pill_class'] ?? (($compatibility['compatible'] ?? false) ? 'dc-pill-success' : 'dc-pill-neutral') }}">
                                            <i class="bi {{ ($compatibility['compatible'] ?? false) ? 'bi-check-circle-fill' : 'bi-info-circle' }}"></i>
                                            {{ $compatibility['badge_label'] ?? (($compatibility['compatible'] ?? false) ? 'Cocok dengan Profil Darah Anda' : 'Tidak Cocok Langsung (Dapat Dibagikan ke Kerabat)') }}
                                        </span>
                                    </div>
                                @endif
                            </div>

                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-3 border-top">
                                <div class="d-flex flex-wrap gap-2">
                                    <button
                                        type="button"
                                        class="btn btn-dc-secondary btn-sm js-share-link-btn"
                                        data-share-url="{{ $shareText }}"
                                    >
                                        <i class="bi bi-share"></i>
                                        <span>Salin Tautan</span>
                                    </button>

                                    <form action="{{ route('discovery.bookmark.toggle', $item) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-dc-soft btn-sm text-danger">
                                            <i class="bi bi-bookmark-x"></i>
                                            Hapus
                                        </button>
                                    </form>
                                </div>

                                @if ($isActive)
                                    <a href="{{ $shareUrl }}" class="btn btn-dc-primary btn-sm">
                                        <i class="bi bi-arrow-right-circle"></i>
                                        Detail &amp; Bantu
                                    </a>
                                @else
                                    <span class="dc-caption text-secondary">Kasus sudah ditutup</span>
                                @endif
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.js-share-link-btn').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const url = btn.dataset.shareUrl;
            const label = btn.querySelector('span');
            try {
                await navigator.clipboard.writeText(url);
                if (label) label.textContent = 'Tersalin!';
                setTimeout(() => {
                    if (label) label.textContent = 'Salin Tautan';
                }, 1800);
            } catch {
                window.prompt('Salin tautan resmi permohonan darah:', url);
            }
        });
    });
});
</script>
@endpush

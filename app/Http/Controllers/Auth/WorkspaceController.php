<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class WorkspaceController extends Controller
{
    /**
     * Display the role-protected workspace and active session security panel.
     */
    public function index(Request $request): View
    {
        $user = $request->user()->load(['region', 'facility']);

        return view('auth.workspace', [
            'user' => $user,
            'quickActions' => $this->resolveRoleActions($user->role),
            'activeSessions' => $this->getActiveSessions($request),
        ]);
    }

    /**
     * Build role-specific workspace shortcuts that automatically activate as features roll out.
     *
     * @return array<int, array<string, mixed>>
     */
    private function resolveRoleActions(UserRole $role): array
    {
        return match ($role) {
            UserRole::PENCARI_DARAH => [
                [
                    'title' => 'Ajukan Permohonan Darah Darurat',
                    'description' => 'Buat permohonan transfusi pasien beserta lampiran surat rujukan dokter atau simpan sebagai draf.',
                    'icon' => 'bi-file-earmark-medical-fill',
                    'url' => Route::has('emergency-requests.create') ? route('emergency-requests.create') : null,
                    'cta' => 'Buat Permohonan',
                ],
                [
                    'title' => 'Riwayat & Status Permohonan Saya',
                    'description' => 'Pantau status verifikasi UDD, jumlah komitmen pendonor, dan koordinasi titik temu di rumah sakit.',
                    'icon' => 'bi-clipboard2-pulse-fill',
                    'url' => Route::has('emergency-requests.index') ? route('emergency-requests.index') : null,
                    'cta' => 'Lihat Riwayat',
                ],
                [
                    'title' => 'Berita Acara Serah Terima (BAST) Digital',
                    'description' => 'Tinjau hasil uji silang serasi (crossmatch), konfirmasi penerimaan darah pasien, dan unduh BAST PDF.',
                    'icon' => 'bi-file-earmark-check-fill',
                    'url' => Route::has('handovers.bast.index') ? route('handovers.bast.index') : null,
                    'cta' => 'Lihat BAST',
                ],
            ],
            UserRole::PENDONOR => [
                [
                    'title' => 'Eksplorasi Kebutuhan Darah Darurat',
                    'description' => 'Temukan pasien yang membutuhkan transfusi sesuai kompatibilitas golongan darah dan jarak terdekat.',
                    'icon' => 'bi-compass-fill',
                    'url' => Route::has('discovery.index') ? route('discovery.index') : null,
                    'cta' => 'Jelajahi Permohonan',
                ],
                [
                    'title' => 'Booking Jadwal Donor & Skrining Mandiri',
                    'description' => 'Pesan kuota sesi harian Gedung UDD atau Mobile Unit dan isi anamnesis digital pra-donor.',
                    'icon' => 'bi-calendar2-heart-fill',
                    'url' => Route::has('bookings.schedules') ? route('bookings.schedules') : null,
                    'cta' => 'Pesan Jadwal',
                ],
                [
                    'title' => 'Komitmen & Koordinasi Saya',
                    'description' => 'Kelola kehadiran donor darurat Anda dan konfirmasi titik temu di fasilitas kesehatan.',
                    'icon' => 'bi-person-check-fill',
                    'url' => Route::has('commitments.index') ? route('commitments.index') : null,
                    'cta' => 'Kelola Komitmen',
                ],
                [
                    'title' => 'Kartu Donor Digital (E-Donor Card) & Loyalitas',
                    'description' => 'Akses E-Donor Card ber-QR terenkripsi, buku log kesehatan donasi seumur hidup, lencana, dan e-sertifikat.',
                    'icon' => 'bi-person-vcard-fill',
                    'url' => Route::has('loyalty.card') ? route('loyalty.card') : null,
                    'cta' => 'Buka E-Donor Card',
                ],
            ],
            UserRole::PETUGAS_UDD => [
                [
                    'title' => 'Antrean Verifikasi Permohonan Medis',
                    'description' => 'Tinjau berkas rujukan dokter yang masuk, setujui penayangan, atau minta revisi resmi.',
                    'icon' => 'bi-shield-check',
                    'url' => Route::has('verifications.index') ? route('verifications.index') : null,
                    'cta' => 'Buka Antrean',
                ],
                [
                    'title' => 'Manajemen Jadwal Gedung & Mobile Unit',
                    'description' => 'Atur kuota sesi harian gedung UDD, agenda donor keliling mitra, dan status operasional slot.',
                    'icon' => 'bi-building-fill-gear',
                    'url' => Route::has('schedules.index') ? route('schedules.index') : null,
                    'cta' => 'Kelola Jadwal',
                ],
                [
                    'title' => 'Pelayanan Klinis, Flebotomi & Lab IMLTD',
                    'description' => 'Catat pemeriksaan fisik pra-donor, nomor barcode kantong penyadapan, dan hasil uji saring lab IMLTD.',
                    'icon' => 'bi-heart-pulse-fill',
                    'url' => Route::has('clinical.examinations.index') ? route('clinical.examinations.index') : null,
                    'cta' => 'Buka Klinis & Lab',
                ],
                [
                    'title' => 'Inventori Kulkas & Rantai Dingin Stok Darah',
                    'description' => 'Kelola stok kantong lolos lab per komponen, mutasi pengeluaran, kedaluwarsa FEFO, dan alert stok kritis.',
                    'icon' => 'bi-box-seam-fill',
                    'url' => Route::has('inventory.units.index') ? route('inventory.units.index') : null,
                    'cta' => 'Kelola Inventori',
                ],
                [
                    'title' => 'Uji Crossmatch & Serah Terima BAST Pasien',
                    'description' => 'Catat hasil uji silang serasi darah pasien, terbitkan BAST digital PDF, dan pantau pemenuhan permohonan.',
                    'icon' => 'bi-patch-check-fill',
                    'url' => Route::has('handovers.crossmatches.index') ? route('handovers.crossmatches.index') : null,
                    'cta' => 'Kelola Serah Terima',
                ],
                [
                    'title' => 'Otorisasi Transfer & Coolbox Antar-Faskes',
                    'description' => 'Validasi Surat Permintaan Darah (SPD) dari BDRS RS, catat nomor segel coolbox, dan suhu keberangkatan.',
                    'icon' => 'bi-truck',
                    'url' => Route::has('transfers.index') ? route('transfers.index') : null,
                    'cta' => 'Kelola Distribusi',
                ],
                [
                    'title' => 'Dashboard Analitik & Laporan Eksekutif',
                    'description' => 'Pantau tren pasokan vs permintaan bulanan, KPI waktu respon, rasio ABO, serta ekspor audit PDF/Excel.',
                    'icon' => 'bi-graph-up-arrow',
                    'url' => Route::has('analytics.index') ? route('analytics.index') : null,
                    'cta' => 'Buka Analitik',
                ],
            ],
            UserRole::PETUGAS_RS => [
                [
                    'title' => 'Surat Permintaan Darah (SPD) & Penerimaan BDRS',
                    'description' => 'Ajukan permintaan droping stok darah ke UDD, pantau segel coolbox, dan verifikasi suhu kedatangan.',
                    'icon' => 'bi-hospital-fill',
                    'url' => Route::has('transfers.index') ? route('transfers.index') : null,
                    'cta' => 'Kelola Transfer SPD',
                ],
                [
                    'title' => 'Uji Crossmatch & Berita Acara Serah Terima (BAST)',
                    'description' => 'Catat hasil uji silang serasi (crossmatch) lab rumah sakit dan terbitkan BAST digital bersama keluarga pasien.',
                    'icon' => 'bi-clipboard2-check-fill',
                    'url' => Route::has('handovers.crossmatches.index') ? route('handovers.crossmatches.index') : null,
                    'cta' => 'Buka Crossmatch & BAST',
                ],
            ],
            UserRole::ADMIN => [
                [
                    'title' => 'Dashboard Analitik & Audit Eksekutif',
                    'description' => 'Evaluasi agregasi lintas-faskes tren pasokan vs permintaan, performa layanan, dan ekspor laporan resmi.',
                    'icon' => 'bi-graph-up-arrow',
                    'url' => Route::has('analytics.index') ? route('analytics.index') : null,
                    'cta' => 'Buka Analitik',
                ],
                [
                    'title' => 'Konfigurasi Sistem & Mitra Faskes',
                    'description' => 'Pemeliharaan integritas akun petugas institusi, master wilayah, dan fasilitas kesehatan mitra.',
                    'icon' => 'bi-sliders2',
                    'url' => route('home'),
                    'cta' => 'Lihat Jejaring Mitra',
                ],
            ],
        };
    }

    /**
     * Retrieve and format active database sessions for the authenticated user.
     */
    private function getActiveSessions(Request $request): Collection
    {
        if (config('session.driver') !== 'database') {
            return collect();
        }

        $currentSessionId = $request->session()->getId();

        return DB::table(config('session.table', 'sessions'))
            ->where('user_id', $request->user()->getAuthIdentifier())
            ->orderByDesc('last_activity')
            ->get()
            ->map(function (object $session) use ($currentSessionId): array {
                return [
                    'id' => $session->id,
                    'ip_address' => $session->ip_address ?: 'Tidak diketahui',
                    'device' => $this->summarizeUserAgent((string) ($session->user_agent ?? '')),
                    'is_current' => $session->id === $currentSessionId,
                    'last_active' => Carbon::createFromTimestamp((int) $session->last_activity)->diffForHumans(),
                ];
            });
    }

    private function summarizeUserAgent(string $userAgent): string
    {
        if ($userAgent === '') {
            return 'Peramban Web';
        }

        $platform = match (true) {
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Macintosh'), str_contains($userAgent, 'Mac OS') => 'macOS',
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'iPhone'), str_contains($userAgent, 'iPad') => 'iOS',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => 'Perangkat Lain',
        };

        $browser = match (true) {
            str_contains($userAgent, 'Edg/') => 'Microsoft Edge',
            str_contains($userAgent, 'Chrome/') => 'Google Chrome',
            str_contains($userAgent, 'Firefox/') => 'Mozilla Firefox',
            str_contains($userAgent, 'Safari/') && ! str_contains($userAgent, 'Chrome/') => 'Safari',
            default => 'Peramban Web',
        };

        return "{$browser} pada {$platform}";
    }
}

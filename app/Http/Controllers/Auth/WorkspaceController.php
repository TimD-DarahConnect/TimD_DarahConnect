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
     * Compact catalog of role-based workspace action cards: [title, description, icon, routeName, cta, directUrl].
     *
     * @var array<string, array<int, array{0: string, 1: string, 2: string, 3: string, 4: string, 5?: bool}>>
     */
    private const ROLE_ACTION_DEFINITIONS = [
        'pencari_darah' => [
            ['Ajukan Permohonan Darah Darurat', 'Buat permohonan transfusi pasien beserta lampiran surat rujukan dokter atau simpan sebagai draf.', 'bi-file-earmark-medical-fill', 'emergency-requests.create', 'Buat Permohonan'],
            ['Riwayat & Status Permohonan Saya', 'Pantau status verifikasi UDD, jumlah komitmen pendonor, dan koordinasi titik temu di rumah sakit.', 'bi-clipboard2-pulse-fill', 'emergency-requests.index', 'Lihat Riwayat'],
            ['Berita Acara Serah Terima (BAST) Digital', 'Tinjau hasil uji silang serasi (crossmatch), konfirmasi penerimaan darah pasien, dan unduh BAST PDF.', 'bi-file-earmark-check-fill', 'handovers.bast.index', 'Lihat BAST'],
        ],
        'pendonor' => [
            ['Eksplorasi Kebutuhan Darah Darurat', 'Temukan pasien yang membutuhkan transfusi sesuai kompatibilitas golongan darah dan jarak terdekat.', 'bi-compass-fill', 'discovery.index', 'Jelajahi Permohonan'],
            ['Booking Jadwal Donor & Skrining Mandiri', 'Pesan kuota sesi harian Gedung UDD atau Mobile Unit dan isi anamnesis digital pra-donor.', 'bi-calendar2-heart-fill', 'bookings.schedules', 'Pesan Jadwal'],
            ['Komitmen & Koordinasi Saya', 'Kelola kehadiran donor darurat Anda dan konfirmasi titik temu di fasilitas kesehatan.', 'bi-person-check-fill', 'commitments.index', 'Kelola Komitmen'],
            ['Kartu Donor Digital (E-Donor Card) & Loyalitas', 'Akses E-Donor Card ber-QR terenkripsi, buku log kesehatan donasi seumur hidup, lencana, dan e-sertifikat.', 'bi-person-vcard-fill', 'loyalty.card', 'Buka E-Donor Card'],
        ],
        'petugas_udd' => [
            ['Antrean Verifikasi Permohonan Medis', 'Tinjau berkas rujukan dokter yang masuk, setujui penayangan, atau minta revisi resmi.', 'bi-shield-check', 'verifications.index', 'Buka Antrean'],
            ['Manajemen Jadwal Gedung & Mobile Unit', 'Atur kuota sesi harian gedung UDD, agenda donor keliling mitra, dan status operasional slot.', 'bi-building-fill-gear', 'schedules.index', 'Kelola Jadwal'],
            ['Pelayanan Klinis, Flebotomi & Lab IMLTD', 'Catat pemeriksaan fisik pra-donor, nomor barcode kantong penyadapan, dan hasil uji saring lab IMLTD.', 'bi-heart-pulse-fill', 'clinical.examinations.index', 'Buka Klinis & Lab'],
            ['Inventori Kulkas & Rantai Dingin Stok Darah', 'Kelola stok kantong lolos lab per komponen, mutasi pengeluaran, kedaluwarsa FEFO, dan alert stok kritis.', 'bi-box-seam-fill', 'inventory.units.index', 'Kelola Inventori'],
            ['Uji Crossmatch & Serah Terima BAST Pasien', 'Catat hasil uji silang serasi darah pasien, terbitkan BAST digital PDF, dan pantau pemenuhan permohonan.', 'bi-patch-check-fill', 'handovers.crossmatches.index', 'Kelola Serah Terima'],
            ['Otorisasi Transfer & Coolbox Antar-Faskes', 'Validasi Surat Permintaan Darah (SPD) dari BDRS RS, catat nomor segel coolbox, dan suhu keberangkatan.', 'bi-truck', 'transfers.index', 'Kelola Distribusi'],
            ['Dashboard Analitik & Laporan Eksekutif', 'Pantau tren pasokan vs permintaan bulanan, KPI waktu respon, rasio ABO, serta ekspor audit PDF/Excel.', 'bi-graph-up-arrow', 'analytics.index', 'Buka Analitik'],
        ],
        'petugas_rs' => [
            ['Surat Permintaan Darah (SPD) & Penerimaan BDRS', 'Ajukan permintaan droping stok darah ke UDD, pantau segel coolbox, dan verifikasi suhu kedatangan.', 'bi-hospital-fill', 'transfers.index', 'Kelola Transfer SPD'],
            ['Uji Crossmatch & Berita Acara Serah Terima (BAST)', 'Catat hasil uji silang serasi (crossmatch) lab rumah sakit dan terbitkan BAST digital bersama keluarga pasien.', 'bi-clipboard2-check-fill', 'handovers.crossmatches.index', 'Buka Crossmatch & BAST'],
        ],
        'admin' => [
            ['Dashboard Analitik & Audit Eksekutif', 'Evaluasi agregasi lintas-faskes tren pasokan vs permintaan, performa layanan, dan ekspor laporan resmi.', 'bi-graph-up-arrow', 'analytics.index', 'Buka Analitik'],
            ['Konfigurasi Sistem & Mitra Faskes', 'Pemeliharaan integritas akun petugas institusi, master wilayah, dan fasilitas kesehatan mitra.', 'bi-sliders2', 'home', 'Lihat Jejaring Mitra', true],
        ],
    ];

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
        $definitions = self::ROLE_ACTION_DEFINITIONS[$role->value] ?? [];

        return array_map(function (array $spec): array {
            [$title, $description, $icon, $routeName, $cta] = $spec;
            $alwaysDirect = $spec[5] ?? false;

            return [
                'title' => $title,
                'description' => $description,
                'icon' => $icon,
                'url' => ($alwaysDirect || Route::has($routeName)) ? route($routeName) : null,
                'cta' => $cta,
            ];
        }, $definitions);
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
            ->map(fn (object $session): array => [
                'id' => $session->id,
                'ip_address' => $session->ip_address ?: 'Tidak diketahui',
                'device' => $this->summarizeUserAgent((string) ($session->user_agent ?? '')),
                'is_current' => $session->id === $currentSessionId,
                'last_active' => Carbon::createFromTimestamp((int) $session->last_activity)->diffForHumans(),
            ]);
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

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DonorMilestone extends Model
{
    use HasFactory;

    protected $fillable = [
        'donor_id',
        'milestone_tier',
        'badge_code',
        'badge_title',
        'certificate_number',
        'verification_hash',
        'donations_at_award',
        'awarded_at',
    ];

    protected function casts(): array
    {
        return [
            'milestone_tier' => 'integer',
            'donations_at_award' => 'integer',
            'awarded_at' => 'datetime',
        ];
    }

    /**
     * Canonical catalog of DarahConnect voluntary donor milestone badges.
     *
     * @return array<int, array{tier: int, code: string, title: string, subtitle: string, icon: string, accent: string, description: string}>
     */
    public static function tierDefinitions(): array
    {
        return [
            1 => [
                'tier' => 1,
                'code' => 'first_drop',
                'title' => 'Donor Perdana',
                'subtitle' => '1 Donasi Terverifikasi',
                'icon' => 'bi-droplet-fill',
                'accent' => '#dc2626',
                'description' => 'Langkah pertama penuh makna menyelamatkan hingga 3 nyawa pasien darurat.',
            ],
            5 => [
                'tier' => 5,
                'code' => 'volunteer_5',
                'title' => 'Relawan Siaga',
                'subtitle' => '5 Donasi Terverifikasi',
                'icon' => 'bi-shield-fill-check',
                'accent' => '#0284c7',
                'description' => 'Konsistensi mulia menjaga ketersediaan stok darah bagi sesama.',
            ],
            10 => [
                'tier' => 10,
                'code' => 'blood_hero_10',
                'title' => 'Pahlawan Darah',
                'subtitle' => '10 Donasi Terverifikasi',
                'icon' => 'bi-award-fill',
                'accent' => '#059669',
                'description' => 'Dedikasi luar biasa sebagai pahlawan kemanusiaan di jejaring UDD PMI.',
            ],
            25 => [
                'tier' => 25,
                'code' => 'humanity_knight_25',
                'title' => 'Satria Kemanusiaan',
                'subtitle' => '25 Donasi Terverifikasi',
                'icon' => 'bi-trophy-fill',
                'accent' => '#d97706',
                'description' => 'Pengabdian jangka panjang yang telah membantu puluhan keluarga pasien.',
            ],
            50 => [
                'tier' => 50,
                'code' => 'honor_charter_50',
                'title' => 'Piagam Kehormatan',
                'subtitle' => '50 Donasi Terverifikasi',
                'icon' => 'bi-gem',
                'accent' => '#7c3aed',
                'description' => 'Penghargaan tertinggi atas keteladanan donor darah sukarela seumur hidup.',
            ],
        ];
    }

    public static function generateCertificateNumber(int $donorId, int $tier): string
    {
        $prefix = sprintf('DC-CERT-%s-%04d-T%02d', now()->format('y'), $donorId, $tier);
        if (! self::where('certificate_number', $prefix)->exists()) {
            return $prefix;
        }

        do {
            $code = $prefix.'-'.Str::upper(Str::random(3));
        } while (self::where('certificate_number', $code)->exists());

        return $code;
    }

    public static function generateVerificationHash(string $certificateNumber, int $donorId): string
    {
        return hash('sha256', $certificateNumber.'|'.$donorId.'|'.Str::uuid()->toString());
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'donor_id');
    }

    public function getShortVerificationCodeAttribute(): string
    {
        return strtoupper(substr((string) $this->verification_hash, 0, 12));
    }

    /**
     * @return array{tier: int, code: string, title: string, subtitle: string, icon: string, accent: string, description: string}
     */
    public function getTierMetaAttribute(): array
    {
        $defs = self::tierDefinitions();

        return $defs[$this->milestone_tier] ?? $defs[1];
    }
}

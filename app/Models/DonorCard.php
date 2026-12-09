<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DonorCard extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_SUSPENDED = 'suspended';
    public const RECOVERY_DAYS = 60;

    protected $fillable = [
        'donor_id',
        'card_number',
        'card_token',
        'encrypted_payload',
        'status',
        'issued_at',
        'token_rotated_at',
        'last_scanned_at',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'token_rotated_at' => 'datetime',
            'last_scanned_at' => 'datetime',
        ];
    }

    public static function generateUniqueCardNumber(): string
    {
        do {
            $number = 'DC-CARD-'.now()->format('y').'-'.str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        } while (self::where('card_number', $number)->exists());

        return $number;
    }

    public static function generateFreshToken(): string
    {
        return hash('sha256', Str::uuid()->toString().'|'.microtime(true).'|'.bin2hex(random_bytes(8)));
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'donor_id');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function getShortSignatureAttribute(): string
    {
        return strtoupper(substr((string) $this->card_token, 0, 8));
    }

    /**
     * Evaluate donor's 60-day post-donation recovery readiness for display on the digital pass.
     *
     * @return array{ready: bool, days_remaining: int, eligible_date: string|null, label: string}
     */
    public function getReadinessStatusAttribute(): array
    {
        $lastDonated = $this->donor?->last_donated_at;
        if ($lastDonated === null) {
            return [
                'ready' => true,
                'days_remaining' => 0,
                'eligible_date' => null,
                'label' => 'Siap Donor Hari Ini',
            ];
        }

        $eligibleDate = $lastDonated->copy()->addDays(self::RECOVERY_DAYS);
        $daysRemaining = (int) today()->diffInDays($eligibleDate, false);

        if ($daysRemaining <= 0) {
            return [
                'ready' => true,
                'days_remaining' => 0,
                'eligible_date' => $eligibleDate->translatedFormat('d M Y'),
                'label' => 'Siap Donor Kembali',
            ];
        }

        return [
            'ready' => false,
            'days_remaining' => $daysRemaining,
            'eligible_date' => $eligibleDate->translatedFormat('d M Y'),
            'label' => "Masa Pemulihan ({$daysRemaining} hari lagi)",
        ];
    }
}

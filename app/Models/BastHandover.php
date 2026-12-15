<?php

namespace App\Models;

use App\Enums\BastHandoverStatus;
use App\Enums\BloodComponent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class BastHandover extends Model
{
    use HasFactory;

    protected $fillable = [
        'bast_number',
        'verification_hash',
        'crossmatch_test_id',
        'blood_request_id',
        'blood_unit_id',
        'facility_id',
        'handed_over_by',
        'confirmed_by_user_id',
        'recipient_name',
        'recipient_relationship',
        'recipient_id_number',
        'recipient_phone',
        'handover_temperature_c',
        'bag_visual_ok',
        'handover_notes',
        'status',
        'staff_signed_at',
        'recipient_signed_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $bast): void {
            if (empty($bast->bast_number)) {
                $bast->bast_number = self::generateUniqueBastNumber();
            }

            if (empty($bast->verification_hash)) {
                $bast->verification_hash = self::generateVerificationHash($bast->bast_number);
            }

            if (empty($bast->staff_signed_at)) {
                $bast->staff_signed_at = now();
            }

            if (empty($bast->status)) {
                $bast->status = BastHandoverStatus::ISSUED_AWAITING_SIGNATURE;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'status' => BastHandoverStatus::class,
            'handover_temperature_c' => 'float',
            'bag_visual_ok' => 'boolean',
            'staff_signed_at' => 'datetime',
            'recipient_signed_at' => 'datetime',
        ];
    }

    public static function generateUniqueBastNumber(): string
    {
        do {
            $code = 'BAST-'.now()->format('ymd').'-'.Str::upper(Str::random(4));
        } while (self::where('bast_number', $code)->exists());

        return $code;
    }

    public static function generateVerificationHash(string $bastNumber): string
    {
        return hash('sha256', $bastNumber.'|'.Str::uuid()->toString().'|'.microtime(true));
    }

    /**
     * @return array<string, string>
     */
    public static function relationshipOptions(): array
    {
        return [
            'Keluarga Pasien' => 'Keluarga / Wali Pasien',
            'Perawat Ruang Rawat' => 'Perawat Ruang Rawat / IGD',
            'Dokter Penanggung Jawab' => 'Dokter Penanggung Jawab (DPJP)',
            'Kurir Medis Internal RS' => 'Kurir Medis Internal Rumah Sakit',
        ];
    }

    public function crossmatchTest(): BelongsTo
    {
        return $this->belongsTo(CrossmatchTest::class);
    }

    public function bloodRequest(): BelongsTo
    {
        return $this->belongsTo(BloodRequest::class);
    }

    public function bloodUnit(): BelongsTo
    {
        return $this->belongsTo(BloodUnit::class);
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handed_over_by');
    }

    public function confirmedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by_user_id');
    }

    public function scopeForFacility(Builder $query, int $facilityId): Builder
    {
        return $query->where('facility_id', $facilityId);
    }

    public function scopeForRequester(Builder $query, int $requesterId): Builder
    {
        return $query->whereHas('bloodRequest', fn (Builder $q) => $q->where('requester_id', $requesterId));
    }

    public function isSignedCompleted(): bool
    {
        return $this->status === BastHandoverStatus::SIGNED_COMPLETED;
    }

    public function getIsTemperatureCompliantAttribute(): bool
    {
        $component = $this->bloodUnit?->component_type;
        if (! $component instanceof BloodComponent) {
            return true;
        }

        return $component->isTemperatureWithinRange((float) $this->handover_temperature_c);
    }

    public function getShortVerificationCodeAttribute(): string
    {
        return strtoupper(substr((string) $this->verification_hash, 0, 12));
    }
}

<?php

namespace App\Models;

use App\Enums\PhysicalExaminationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PhysicalExamination extends Model
{
    use HasFactory;

    public const CHANNEL_BOOKING_QR = 'booking_qr';

    public const CHANNEL_EMERGENCY_PLEDGE = 'emergency_pledge';

    public const CHANNEL_WALK_IN = 'walk_in';

    protected $fillable = [
        'exam_code',
        'facility_id',
        'examiner_id',
        'donor_id',
        'donor_booking_id',
        'donor_commitment_id',
        'checkin_channel',
        'systolic_bp',
        'diastolic_bp',
        'hemoglobin_level',
        'weight_kg',
        'body_temperature_c',
        'pulse_bpm',
        'arm_skin_healthy',
        'eligibility_status',
        'recommended_bag_volume_ml',
        'deferral_reasons',
        'deferred_until',
        'clinical_notes',
        'examined_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $exam): void {
            if (empty($exam->exam_code)) {
                $exam->exam_code = self::generateUniqueCode();
            }

            if (empty($exam->examined_at)) {
                $exam->examined_at = now();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'systolic_bp' => 'integer',
            'diastolic_bp' => 'integer',
            'hemoglobin_level' => 'float',
            'weight_kg' => 'float',
            'body_temperature_c' => 'float',
            'pulse_bpm' => 'integer',
            'arm_skin_healthy' => 'boolean',
            'eligibility_status' => PhysicalExaminationStatus::class,
            'recommended_bag_volume_ml' => 'integer',
            'deferral_reasons' => 'array',
            'deferred_until' => 'date',
            'examined_at' => 'datetime',
        ];
    }

    public static function generateUniqueCode(): string
    {
        do {
            $code = 'DC-EXM-'.now()->format('ymd').'-'.Str::upper(Str::random(4));
        } while (self::where('exam_code', $code)->exists());

        return $code;
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function examiner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'examiner_id');
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'donor_id');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(DonorBooking::class, 'donor_booking_id');
    }

    public function commitment(): BelongsTo
    {
        return $this->belongsTo(DonorCommitment::class, 'donor_commitment_id');
    }

    public function bloodDonation(): HasOne
    {
        return $this->hasOne(BloodDonation::class);
    }

    public function scopeForFacility(Builder $query, int $facilityId): Builder
    {
        return $query->where('facility_id', $facilityId);
    }

    public function scopeEligible(Builder $query): Builder
    {
        return $query->where('eligibility_status', PhysicalExaminationStatus::ELIGIBLE->value);
    }

    public function scopeDeferred(Builder $query): Builder
    {
        return $query->whereIn('eligibility_status', [
            PhysicalExaminationStatus::DEFERRED_TEMPORARY->value,
            PhysicalExaminationStatus::DEFERRED_PERMANENT->value,
        ]);
    }

    public function isEligible(): bool
    {
        return $this->eligibility_status === PhysicalExaminationStatus::ELIGIBLE;
    }

    public function hasPhlebotomyRecord(): bool
    {
        return Schema::hasTable('blood_donations')
            && $this->bloodDonation()->exists();
    }

    public function getBloodPressureLabelAttribute(): string
    {
        return "{$this->systolic_bp}/{$this->diastolic_bp} mmHg";
    }

    public function getCheckinChannelLabelAttribute(): string
    {
        return match ($this->checkin_channel) {
            self::CHANNEL_BOOKING_QR => 'Tiket QR Booking Sesi',
            self::CHANNEL_EMERGENCY_PLEDGE => 'Komitmen Donor Darurat',
            default => 'Pendonor Walk-In',
        };
    }
}
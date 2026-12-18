<?php

namespace App\Models;

use App\Enums\BloodComponent;
use App\Enums\BloodRequestStatus;
use App\Enums\BloodType;
use App\Enums\Rhesus;
use App\Enums\UrgencyLevel;
use App\Models\Concerns\GeneratesUniqueCodes;
use App\Models\Concerns\HasBloodGroupAndFacilityScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BloodRequest extends Model
{
    use GeneratesUniqueCodes;
    use HasBloodGroupAndFacilityScope;
    use HasFactory;

    protected $fillable = [
        'request_code', 'requester_id', 'facility_id', 'patient_name', 'patient_age',
        'patient_gender', 'patient_relationship', 'medical_record_number', 'ward_room',
        'clinical_diagnosis', 'hemoglobin_level', 'blood_type', 'rhesus', 'component_type',
        'bags_needed', 'bags_fulfilled', 'urgency_level', 'needed_at', 'additional_notes',
        'doctor_name', 'referral_letter_path', 'referral_letter_original_name',
        'referral_letter_mime', 'referral_letter_size', 'status', 'submitted_at',
        'verified_by', 'verified_at', 'verification_notes', 'expires_at',
        'cancelled_at', 'cancellation_reason',
    ];

    protected $casts = [
        'patient_age' => 'integer',
        'hemoglobin_level' => 'float',
        'blood_type' => BloodType::class,
        'rhesus' => Rhesus::class,
        'component_type' => BloodComponent::class,
        'bags_needed' => 'integer',
        'bags_fulfilled' => 'integer',
        'urgency_level' => UrgencyLevel::class,
        'needed_at' => 'datetime',
        'referral_letter_size' => 'integer',
        'status' => BloodRequestStatus::class,
        'submitted_at' => 'datetime',
        'verified_at' => 'datetime',
        'expires_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $bloodRequest): void {
            if (empty($bloodRequest->request_code)) {
                $bloodRequest->request_code = self::generateUniqueCode();
            }
        });
    }

    public static function generateUniqueCode(): string
    {
        return self::generateUniqueDailyCode('request_code', 'DC-REQ');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function commitments(): HasMany
    {
        return $this->hasMany(DonorCommitment::class);
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(RequestVerification::class)
            ->orderByDesc('decided_at')
            ->orderByDesc('id');
    }

    public function scopeForRequester(Builder $query, int $userId): Builder
    {
        return $query->where('requester_id', $userId);
    }

    public function scopePendingVerification(Builder $query): Builder
    {
        return $query->where('status', BloodRequestStatus::PENDING_VERIFICATION->value);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where('status', BloodRequestStatus::ACTIVE->value)
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function scopeOrderByUrgency(Builder $query): Builder
    {
        return $query->orderByRaw(
            "CASE urgency_level WHEN 'critical' THEN 1 WHEN 'urgent' THEN 2 ELSE 3 END ASC"
        );
    }

    public function getRemainingBagsAttribute(): int
    {
        return max(0, (int) $this->bags_needed - (int) $this->bags_fulfilled);
    }

    public function getFulfillmentPercentageAttribute(): int
    {
        return $this->bags_needed > 0
            ? (int) min(100, round(($this->bags_fulfilled / $this->bags_needed) * 100))
            : 0;
    }

    public function getHemoglobinSeverityLabelAttribute(): ?string
    {
        if ($this->hemoglobin_level === null) {
            return null;
        }

        return match (true) {
            $this->hemoglobin_level < 7.0 => 'Anemia Berat / Kritis',
            $this->hemoglobin_level < 10.0 => 'Anemia Sedang',
            default => 'Indikasi Perioperatif / Pemeliharaan',
        };
    }

    public function hasReferralLetter(): bool
    {
        return ! empty($this->referral_letter_path);
    }

    public function isPendingVerification(): bool
    {
        return $this->status === BloodRequestStatus::PENDING_VERIFICATION;
    }

    public function isEditableByRequester(): bool
    {
        return $this->status instanceof BloodRequestStatus && $this->status->isEditableByRequester();
    }

    public function isCancellableByRequester(): bool
    {
        return $this->status instanceof BloodRequestStatus && $this->status->isCancellableByRequester();
    }

    public function acceptsNewPledges(): bool
    {
        $isExpired = $this->expires_at !== null && $this->expires_at->isPast();

        return $this->status === BloodRequestStatus::ACTIVE && ! $isExpired && $this->remaining_bags > 0;
    }
}

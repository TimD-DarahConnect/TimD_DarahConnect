<?php

namespace App\Models;

use App\Enums\BloodComponent;
use App\Enums\BloodDonationStatus;
use App\Enums\BloodType;
use App\Enums\Rhesus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class BloodDonation extends Model
{
    use HasFactory;

    public const BAG_SINGLE = 'single';
    public const BAG_DOUBLE = 'double';
    public const BAG_TRIPLE = 'triple';
    public const BAG_QUADRUPLE = 'quadruple';
    public const BAG_APHERESIS = 'apheresis';

    public const REACTION_NONE = 'none';
    public const REACTION_MILD_DIZZINESS = 'mild_dizziness';
    public const REACTION_HEMATOMA = 'hematoma';
    public const REACTION_VASOVAGAL = 'vasovagal_syncope';

    protected $fillable = [
        'donation_code',
        'bag_barcode',
        'physical_examination_id',
        'facility_id',
        'donor_id',
        'phlebotomist_id',
        'blood_type',
        'rhesus',
        'component_type',
        'bag_type',
        'volume_ml',
        'venipuncture_arm',
        'duration_minutes',
        'donor_reaction',
        'reaction_notes',
        'status',
        'collected_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $donation): void {
            if (empty($donation->donation_code)) {
                $donation->donation_code = self::generateUniqueDonationCode();
            }

            if (empty($donation->bag_barcode)) {
                $donation->bag_barcode = self::generateUniqueBagBarcode();
            }

            if (empty($donation->collected_at)) {
                $donation->collected_at = now();
            }

            if (empty($donation->status)) {
                $donation->status = BloodDonationStatus::AWAITING_IMLTD;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'blood_type' => BloodType::class,
            'rhesus' => Rhesus::class,
            'component_type' => BloodComponent::class,
            'status' => BloodDonationStatus::class,
            'volume_ml' => 'integer',
            'duration_minutes' => 'integer',
            'collected_at' => 'datetime',
        ];
    }

    public static function generateUniqueDonationCode(): string
    {
        do {
            $code = 'DC-DON-'.now()->format('ymd').'-'.Str::upper(Str::random(4));
        } while (self::where('donation_code', $code)->exists());

        return $code;
    }

    public static function generateUniqueBagBarcode(): string
    {
        do {
            $code = 'DC-FLB-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        } while (self::where('bag_barcode', $code)->exists());

        return $code;
    }

    /**
     * @return array<string, string>
     */
    public static function bagTypeOptions(): array
    {
        return [
            self::BAG_SINGLE => 'Single Bag (Whole Blood)',
            self::BAG_DOUBLE => 'Double Bag (PRC + Plasma)',
            self::BAG_TRIPLE => 'Triple Bag (PRC + TC + FFP)',
            self::BAG_QUADRUPLE => 'Quadruple Bag (Leukodepleted)',
            self::BAG_APHERESIS => 'Kit Aferesis (Trombosit/Plasma)',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function reactionOptions(): array
    {
        return [
            self::REACTION_NONE => 'Tidak Ada Reaksi (Normal & Stabil)',
            self::REACTION_MILD_DIZZINESS => 'Pusing Ringan / Pucat Sementara',
            self::REACTION_HEMATOMA => 'Memar Ringan / Hematoma Bekas Tusukan',
            self::REACTION_VASOVAGAL => 'Reaksi Vasovagal (Observasi Ruang Pemulihan)',
        ];
    }

    public function physicalExamination(): BelongsTo
    {
        return $this->belongsTo(PhysicalExamination::class);
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'donor_id');
    }

    public function phlebotomist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'phlebotomist_id');
    }

    public function scopeForFacility(Builder $query, int $facilityId): Builder
    {
        return $query->where('facility_id', $facilityId);
    }

    public function scopeAwaitingImltd(Builder $query): Builder
    {
        return $query->where('status', BloodDonationStatus::AWAITING_IMLTD->value);
    }

    public function scopeCleared(Builder $query): Builder
    {
        return $query->where('status', BloodDonationStatus::IMLTD_CLEARED->value);
    }

    public function hasImltdScreening(): bool
    {
        if (! Schema::hasTable('imltd_screenings')) {
            return false;
        }

        return DB::table('imltd_screenings')
            ->where('blood_donation_id', $this->id)
            ->exists();
    }

    public function getBloodGroupLabelAttribute(): string
    {
        return ($this->blood_type?->value ?? '').($this->rhesus?->value ?? '');
    }

    public function getBagTypeLabelAttribute(): string
    {
        return self::bagTypeOptions()[$this->bag_type] ?? Str::headline($this->bag_type);
    }

    public function getDonorReactionLabelAttribute(): string
    {
        return self::reactionOptions()[$this->donor_reaction] ?? Str::headline($this->donor_reaction);
    }

    public function getVenipunctureArmLabelAttribute(): string
    {
        return $this->venipuncture_arm === 'right' ? 'Lengan Kanan' : 'Lengan Kiri';
    }
}

<?php

namespace App\Models;

use App\Enums\BloodComponent;
use App\Enums\BloodType;
use App\Enums\BloodUnitStatus;
use App\Enums\Rhesus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class BloodUnit extends Model
{
    use HasFactory;

    public const NEAR_EXPIRY_DAYS = 5;

    protected $fillable = [
        'bag_barcode',
        'facility_id',
        'recorded_by',
        'blood_donation_id',
        'blood_type',
        'rhesus',
        'component_type',
        'volume_ml',
        'collection_date',
        'expires_at',
        'storage_unit_code',
        'storage_temperature_c',
        'imltd_lab_ref',
        'status',
        'notes',
        'stored_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $unit): void {
            if (empty($unit->bag_barcode)) {
                $unit->bag_barcode = self::generateUniqueBarcode();
            }

            if (empty($unit->stored_at)) {
                $unit->stored_at = now();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'blood_type' => BloodType::class,
            'rhesus' => Rhesus::class,
            'component_type' => BloodComponent::class,
            'volume_ml' => 'integer',
            'collection_date' => 'date',
            'expires_at' => 'date',
            'storage_temperature_c' => 'float',
            'status' => BloodUnitStatus::class,
            'stored_at' => 'datetime',
        ];
    }

    public static function generateUniqueBarcode(): string
    {
        do {
            $code = 'DC-BAG-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        } while (self::where('bag_barcode', $code)->exists());

        return $code;
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function scopeForFacility(Builder $query, int $facilityId): Builder
    {
        return $query->where('facility_id', $facilityId);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query
            ->where('status', BloodUnitStatus::AVAILABLE->value)
            ->whereDate('expires_at', '>=', today());
    }

    public function scopeExpiringSoon(Builder $query, int $days = self::NEAR_EXPIRY_DAYS): Builder
    {
        return $query
            ->where('status', BloodUnitStatus::AVAILABLE->value)
            ->whereDate('expires_at', '>=', today())
            ->whereDate('expires_at', '<=', today()->addDays($days));
    }

    public function scopeOrderByFefo(Builder $query): Builder
    {
        return $query->orderBy('expires_at')->orderBy('id');
    }

    public function isAvailable(): bool
    {
        return $this->status === BloodUnitStatus::AVAILABLE && ! $this->is_expired;
    }

    public function getBloodGroupLabelAttribute(): string
    {
        $bt = $this->blood_type instanceof BloodType ? $this->blood_type->value : (string) $this->blood_type;
        $rh = $this->rhesus instanceof Rhesus ? $this->rhesus->value : (string) $this->rhesus;

        return $bt.$rh;
    }

    public function getDaysUntilExpiryAttribute(): int
    {
        return (int) today()->diffInDays($this->expires_at, false);
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->expires_at !== null && $this->expires_at->lt(today());
    }

    public function getIsNearExpiryAttribute(): bool
    {
        return ! $this->is_expired
            && $this->status === BloodUnitStatus::AVAILABLE
            && $this->days_until_expiry <= self::NEAR_EXPIRY_DAYS;
    }

    public function getIsTemperatureCompliantAttribute(): bool
    {
        if (! $this->component_type instanceof BloodComponent) {
            return false;
        }

        return $this->component_type->isTemperatureWithinRange((float) $this->storage_temperature_c);
    }
}

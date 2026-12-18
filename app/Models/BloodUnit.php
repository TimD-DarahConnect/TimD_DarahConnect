<?php

namespace App\Models;

use App\Enums\BloodComponent;
use App\Enums\BloodType;
use App\Enums\BloodUnitStatus;
use App\Enums\Rhesus;
use App\Models\Concerns\GeneratesUniqueCodes;
use App\Models\Concerns\HasBloodGroupAndFacilityScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BloodUnit extends Model
{
    use GeneratesUniqueCodes;
    use HasBloodGroupAndFacilityScope;
    use HasFactory;

    public const NEAR_EXPIRY_DAYS = 5;

    protected $fillable = [
        'bag_barcode', 'facility_id', 'recorded_by', 'blood_donation_id',
        'blood_type', 'rhesus', 'component_type', 'volume_ml',
        'collection_date', 'expires_at', 'storage_unit_code', 'storage_temperature_c',
        'imltd_lab_ref', 'status', 'notes', 'stored_at',
    ];

    protected static function booted(): void
    {
        static::creating(fn (self $unit) => $unit->applyCreationDefaults());
    }

    public function applyCreationDefaults(): void
    {
        $this->bag_barcode = $this->bag_barcode ?: self::generateUniqueBarcode();
        $this->stored_at = $this->stored_at ?: now();
    }

    protected function casts(): array
    {
        return [
            'blood_type' => BloodType::class, 'rhesus' => Rhesus::class,
            'component_type' => BloodComponent::class, 'status' => BloodUnitStatus::class,
            'volume_ml' => 'integer', 'storage_temperature_c' => 'float',
            'collection_date' => 'date', 'expires_at' => 'date', 'stored_at' => 'datetime',
        ];
    }

    public static function generateUniqueBarcode(): string
    {
        return self::generateUniqueDailyCode('bag_barcode', 'DC-BAG', 5);
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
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
            ->available()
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
        return $this->isAvailable() && $this->days_until_expiry <= self::NEAR_EXPIRY_DAYS;
    }

    public function getIsTemperatureCompliantAttribute(): bool
    {
        return $this->component_type instanceof BloodComponent
            && $this->component_type->isTemperatureWithinRange((float) $this->storage_temperature_c);
    }
}

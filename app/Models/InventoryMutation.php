<?php

namespace App\Models;

use App\Enums\BloodUnitStatus;
use App\Enums\InventoryMutationType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class InventoryMutation extends Model
{
    use HasFactory;

    protected $fillable = [
        'mutation_code',
        'blood_unit_id',
        'facility_id',
        'performed_by',
        'mutation_type',
        'previous_status',
        'new_status',
        'destination_facility_id',
        'reference_code',
        'recipient_name',
        'handover_temperature_c',
        'reason_notes',
        'mutated_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $mutation): void {
            if (empty($mutation->mutation_code)) {
                $mutation->mutation_code = self::generateUniqueCode();
            }

            if (empty($mutation->mutated_at)) {
                $mutation->mutated_at = now();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'mutation_type' => InventoryMutationType::class,
            'previous_status' => BloodUnitStatus::class,
            'new_status' => BloodUnitStatus::class,
            'handover_temperature_c' => 'float',
            'mutated_at' => 'datetime',
        ];
    }

    public static function generateUniqueCode(): string
    {
        do {
            $code = 'DC-MUT-'.now()->format('ymd').'-'.Str::upper(Str::random(4));
        } while (self::where('mutation_code', $code)->exists());

        return $code;
    }

    public function bloodUnit(): BelongsTo
    {
        return $this->belongsTo(BloodUnit::class);
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    public function destinationFacility(): BelongsTo
    {
        return $this->belongsTo(Facility::class, 'destination_facility_id');
    }

    public function scopeForFacility(Builder $query, int $facilityId): Builder
    {
        return $query->where('facility_id', $facilityId);
    }

    public function scopeOutflows(Builder $query): Builder
    {
        return $query->whereIn('mutation_type', [
            InventoryMutationType::PATIENT_TRANSFUSION->value,
            InventoryMutationType::INTER_UDD_TRANSFER->value,
            InventoryMutationType::EXPIRED_DAMAGED->value,
        ]);
    }
}

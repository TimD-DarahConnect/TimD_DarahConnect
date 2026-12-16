<?php

namespace App\Models;

use App\Enums\BloodComponent;
use App\Enums\BloodType;
use App\Enums\Rhesus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryThreshold extends Model
{
    use HasFactory;

    protected $fillable = [
        'facility_id',
        'blood_type',
        'rhesus',
        'component_type',
        'minimum_safe_bags',
        'warning_buffer_bags',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'blood_type' => BloodType::class,
            'rhesus' => Rhesus::class,
            'component_type' => BloodComponent::class,
            'minimum_safe_bags' => 'integer',
            'warning_buffer_bags' => 'integer',
        ];
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeForFacility(Builder $query, int $facilityId): Builder
    {
        return $query->where('facility_id', $facilityId);
    }
}

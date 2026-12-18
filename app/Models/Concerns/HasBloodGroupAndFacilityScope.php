<?php

namespace App\Models\Concerns;

use App\Enums\BloodType;
use App\Enums\Rhesus;
use Illuminate\Database\Eloquent\Builder;

trait HasBloodGroupAndFacilityScope
{
    public function scopeForFacility(Builder $query, int $facilityId): Builder
    {
        return $query->where('facility_id', $facilityId);
    }

    public function getBloodGroupLabelAttribute(): string
    {
        $bt = $this->blood_type instanceof BloodType ? $this->blood_type->value : (string) ($this->blood_type ?? '');
        $rh = $this->rhesus instanceof Rhesus ? $this->rhesus->value : (string) ($this->rhesus ?? '');

        return $bt.$rh;
    }
}

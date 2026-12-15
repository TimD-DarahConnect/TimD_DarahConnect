<?php

namespace App\Models;

use App\Enums\CrossmatchResult;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CrossmatchTest extends Model
{
    use HasFactory;

    public const METHOD_GEL_CARD = 'gel_card';
    public const METHOD_TUBE_AHG = 'tube_ahg';

    protected $fillable = [
        'crossmatch_code',
        'blood_request_id',
        'blood_unit_id',
        'facility_id',
        'tested_by',
        'patient_sample_code',
        'test_method',
        'abo_rh_compatible',
        'major_phase',
        'minor_phase',
        'auto_control',
        'direct_coombs',
        'result',
        'evaluation_reasons',
        'lab_notes',
        'tested_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $test): void {
            if (empty($test->crossmatch_code)) {
                $test->crossmatch_code = self::generateUniqueCode();
            }

            if (empty($test->tested_at)) {
                $test->tested_at = now();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'abo_rh_compatible' => 'boolean',
            'result' => CrossmatchResult::class,
            'evaluation_reasons' => 'array',
            'tested_at' => 'datetime',
        ];
    }

    public static function generateUniqueCode(): string
    {
        do {
            $code = 'DC-XMT-'.now()->format('ymd').'-'.Str::upper(Str::random(4));
        } while (self::where('crossmatch_code', $code)->exists());

        return $code;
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

    public function tester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tested_by');
    }

    public function scopeCompatible(Builder $query): Builder
    {
        return $query->where('result', CrossmatchResult::COMPATIBLE->value);
    }

    public function scopeIncompatible(Builder $query): Builder
    {
        return $query->whereIn('result', [
            CrossmatchResult::INCOMPATIBLE->value,
            CrossmatchResult::MINOR_INCOMPATIBLE->value,
        ]);
    }

    public function scopeForFacility(Builder $query, int $facilityId): Builder
    {
        return $query->where('facility_id', $facilityId);
    }

    public function isCompatible(): bool
    {
        return $this->result === CrossmatchResult::COMPATIBLE;
    }

    public function hasBastHandover(): bool
    {
        if (! Schema::hasTable('bast_handovers')) {
            return false;
        }

        return DB::table('bast_handovers')
            ->where('crossmatch_test_id', $this->id)
            ->exists();
    }

    public function getTestMethodLabelAttribute(): string
    {
        return match ($this->test_method) {
            self::METHOD_TUBE_AHG => 'Metode Tabung 3 Fase (Saline / Bovine / AHG)',
            default => 'Metode Gel Card Coombs (LISS/AHG)',
        };
    }

    public function getPhaseSummaryLabelAttribute(): string
    {
        return sprintf(
            'Mayor: %s · Minor: %s · Auto: %s · DCT: %s',
            strtoupper($this->major_phase),
            strtoupper($this->minor_phase),
            strtoupper($this->auto_control),
            strtoupper($this->direct_coombs)
        );
    }
}

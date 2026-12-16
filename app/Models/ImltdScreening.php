<?php

namespace App\Models;

use App\Enums\ImltdOutcome;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ImltdScreening extends Model
{
    use HasFactory;

    public const METHOD_CHLIA_ELISA = 'chlia_elisa';
    public const METHOD_NAT_PCR = 'nat_pcr';
    public const METHOD_RAPID = 'rapid_immunochromatography';

    public const RESULT_NON_REACTIVE = 'non_reactive';
    public const RESULT_REACTIVE = 'reactive';
    public const RESULT_GRAYZONE = 'grayzone';

    protected $fillable = [
        'lab_ref_code',
        'blood_donation_id',
        'facility_id',
        'analyst_id',
        'test_method',
        'hiv_result',
        'hbsag_result',
        'hcv_result',
        'syphilis_result',
        'outcome',
        'reactive_parameters',
        'disposal_protocol_code',
        'lab_notes',
        'screened_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $screening): void {
            if (empty($screening->lab_ref_code)) {
                $screening->lab_ref_code = self::generateUniqueLabRef();
            }

            if (empty($screening->screened_at)) {
                $screening->screened_at = now();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'outcome' => ImltdOutcome::class,
            'reactive_parameters' => 'array',
            'screened_at' => 'datetime',
        ];
    }

    public static function generateUniqueLabRef(): string
    {
        do {
            $code = 'IMLTD-'.now()->format('ymd').'-'.Str::upper(Str::random(4));
        } while (self::where('lab_ref_code', $code)->exists());

        return $code;
    }

    public static function generateDisposalCode(): string
    {
        return 'BA-AFKIR-'.now()->format('ymd').'-'.Str::upper(Str::random(4));
    }

    /**
     * @return array<string, string>
     */
    public static function methodOptions(): array
    {
        return [
            self::METHOD_CHLIA_ELISA => 'ChLIA / ELISA (Standar Utama UDD PMI)',
            self::METHOD_NAT_PCR => 'NAT / PCR (Nucleic Acid Testing)',
            self::METHOD_RAPID => 'Rapid Immunochromatography (Darurat)',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function resultOptions(): array
    {
        return [
            self::RESULT_NON_REACTIVE => 'Non-Reaktif (Negatif / Aman)',
            self::RESULT_REACTIVE => 'Reaktif (Positif — Wajib Afkir)',
            self::RESULT_GRAYZONE => 'Grayzone / Meragukan (Karantina & Afkir)',
        ];
    }

    public function bloodDonation(): BelongsTo
    {
        return $this->belongsTo(BloodDonation::class);
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function analyst(): BelongsTo
    {
        return $this->belongsTo(User::class, 'analyst_id');
    }

    public function scopeForFacility(Builder $query, int $facilityId): Builder
    {
        return $query->where('facility_id', $facilityId);
    }

    public function scopeCleared(Builder $query): Builder
    {
        return $query->where('outcome', ImltdOutcome::CLEARED->value);
    }

    public function scopeQuarantined(Builder $query): Builder
    {
        return $query->where('outcome', ImltdOutcome::QUARANTINED_DISPOSED->value);
    }

    public function isCleared(): bool
    {
        return $this->outcome === ImltdOutcome::CLEARED;
    }

    public function getTestMethodLabelAttribute(): string
    {
        return self::methodOptions()[$this->test_method] ?? Str::headline($this->test_method);
    }

    /**
     * @return array<int, array{key: string, label: string, value: string, is_safe: bool}>
     */
    public function getParameterMatrixAttribute(): array
    {
        $defs = [
            ['key' => 'hiv_result', 'label' => 'Anti-HIV 1/2 (HIV)', 'value' => (string) $this->hiv_result],
            ['key' => 'hbsag_result', 'label' => 'HBsAg (Hepatitis B)', 'value' => (string) $this->hbsag_result],
            ['key' => 'hcv_result', 'label' => 'Anti-HCV (Hepatitis C)', 'value' => (string) $this->hcv_result],
            ['key' => 'syphilis_result', 'label' => 'TPHA / RPR (Sifilis)', 'value' => (string) $this->syphilis_result],
        ];

        return array_map(fn (array $row): array => [
            'key' => $row['key'],
            'label' => $row['label'],
            'value' => $row['value'],
            'label_result' => self::resultOptions()[$row['value']] ?? Str::headline($row['value']),
            'is_safe' => $row['value'] === self::RESULT_NON_REACTIVE,
        ], $defs);
    }
}

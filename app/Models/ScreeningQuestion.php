<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ScreeningQuestion extends Model
{
    use HasFactory;

    private const CATALOG_KEYS = [
        'question_code',
        'sort_order',
        'section_key',
        'section_title',
        'question_text',
        'expected_answer',
        'deferral_note',
    ];

    protected $fillable = [
        'question_code', 'sort_order', 'section_key', 'section_title',
        'question_text', 'expected_answer', 'deferral_note', 'is_active',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'expected_answer' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    public static function ensureCatalogExists(): void
    {
        if (self::query()->count() >= 20) {
            return;
        }

        foreach (self::standardPmiCatalog() as $item) {
            self::updateOrCreate(['question_code' => $item['question_code']], $item);
        }
    }

    /**
     * Standard 20-question pre-donation anamnesis catalog (Permenkes RI No. 91/2015 & UDD PMI).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function standardPmiCatalog(): array
    {
        /** @var array<int, array<int, mixed>> $tuples */
        $tuples = config('pmi_screening_catalog', []);

        return array_map(
            static fn (array $row): array => array_combine(self::CATALOG_KEYS, $row) + ['is_active' => true],
            $tuples
        );
    }
}

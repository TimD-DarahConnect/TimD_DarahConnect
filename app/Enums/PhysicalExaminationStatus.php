<?php

namespace App\Enums;

enum PhysicalExaminationStatus: string
{
    case ELIGIBLE = 'eligible';
    case DEFERRED_TEMPORARY = 'deferred_temporary';
    case DEFERRED_PERMANENT = 'deferred_permanent';

    public function label(): string
    {
        return match ($this) {
            self::ELIGIBLE => 'Lolos Layak Flebotomi',
            self::DEFERRED_TEMPORARY => 'Ditunda Sementara',
            self::DEFERRED_PERMANENT => 'Tidak Layak Medis',
        };
    }

    public function pillClass(): string
    {
        return match ($this) {
            self::ELIGIBLE => 'dc-pill-success',
            self::DEFERRED_TEMPORARY => 'dc-pill-warning',
            self::DEFERRED_PERMANENT => 'dc-pill-critical',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::ELIGIBLE => 'bi-check-circle-fill',
            self::DEFERRED_TEMPORARY => 'bi-clock-history',
            self::DEFERRED_PERMANENT => 'bi-x-octagon-fill',
        };
    }

    public function isEligible(): bool
    {
        return $this === self::ELIGIBLE;
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}

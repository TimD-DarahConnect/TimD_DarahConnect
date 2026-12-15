<?php

namespace App\Enums;

enum CrossmatchResult: string
{
    case COMPATIBLE = 'compatible';
    case MINOR_INCOMPATIBLE = 'minor_incompatible';
    case INCOMPATIBLE = 'incompatible';

    public function label(): string
    {
        return match ($this) {
            self::COMPATIBLE => 'Kompatibel (Aman Transfusi)',
            self::MINOR_INCOMPATIBLE => 'Inkompatibel Minor (Evaluasi DPJP)',
            self::INCOMPATIBLE => 'Inkompatibel (Ditolak Medis)',
        };
    }

    public function pillClass(): string
    {
        return match ($this) {
            self::COMPATIBLE => 'dc-pill-success',
            self::MINOR_INCOMPATIBLE => 'dc-pill-warning',
            self::INCOMPATIBLE => 'dc-pill-critical',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::COMPATIBLE => 'bi-check-circle-fill',
            self::MINOR_INCOMPATIBLE => 'bi-exclamation-triangle-fill',
            self::INCOMPATIBLE => 'bi-x-octagon-fill',
        };
    }

    public function isSafeForRelease(): bool
    {
        return $this === self::COMPATIBLE;
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}

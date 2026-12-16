<?php

namespace App\Enums;

enum ImltdOutcome: string
{
    case CLEARED = 'cleared';
    case QUARANTINED_DISPOSED = 'quarantined_disposed';

    public function label(): string
    {
        return match ($this) {
            self::CLEARED => 'Lolos Aman (Non-Reaktif)',
            self::QUARANTINED_DISPOSED => 'Reaktif / Grayzone — Karantina & Afkir',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::CLEARED => 'Lolos Aman',
            self::QUARANTINED_DISPOSED => 'Karantina / Afkir',
        };
    }

    public function pillClass(): string
    {
        return match ($this) {
            self::CLEARED => 'dc-pill-success',
            self::QUARANTINED_DISPOSED => 'dc-pill-critical',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::CLEARED => 'bi-shield-check',
            self::QUARANTINED_DISPOSED => 'bi-exclamation-octagon-fill',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}

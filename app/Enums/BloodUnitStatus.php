<?php

namespace App\Enums;

enum BloodUnitStatus: string
{
    case AVAILABLE = 'available';
    case RESERVED = 'reserved';
    case DISPENSED = 'dispensed';
    case EXPIRED = 'expired';
    case DISCARDED = 'discarded';

    public function label(): string
    {
        return match ($this) {
            self::AVAILABLE => 'Tersedia di Kulkas',
            self::RESERVED => 'Direservasi / Crossmatch',
            self::DISPENSED => 'Telah Dikeluarkan',
            self::EXPIRED => 'Kedaluwarsa',
            self::DISCARDED => 'Afkir / Dimusnahkan',
        };
    }

    public function pillClass(): string
    {
        return match ($this) {
            self::AVAILABLE => 'dc-pill-success',
            self::RESERVED => 'dc-pill-warning',
            self::DISPENSED => 'dc-pill-neutral',
            self::EXPIRED, self::DISCARDED => 'dc-pill-critical',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::AVAILABLE => 'bi-check-circle-fill',
            self::RESERVED => 'bi-bookmark-check-fill',
            self::DISPENSED => 'bi-box-arrow-up-right',
            self::EXPIRED => 'bi-calendar-x-fill',
            self::DISCARDED => 'bi-trash3-fill',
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

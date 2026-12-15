<?php

namespace App\Enums;

enum BloodDonationStatus: string
{
    case AWAITING_IMLTD = 'awaiting_imltd';
    case IMLTD_CLEARED = 'imltd_cleared';
    case QUARANTINED_DISPOSED = 'quarantined_disposed';
    case STORED_IN_INVENTORY = 'stored_in_inventory';

    public function label(): string
    {
        return match ($this) {
            self::AWAITING_IMLTD => 'Menunggu Uji Lab IMLTD',
            self::IMLTD_CLEARED => 'Lolos Uji IMLTD (Aman)',
            self::QUARANTINED_DISPOSED => 'Reaktif / Afkir Lab',
            self::STORED_IN_INVENTORY => 'Masuk Inventori Kulkas',
        };
    }

    public function pillClass(): string
    {
        return match ($this) {
            self::AWAITING_IMLTD => 'dc-pill-warning',
            self::IMLTD_CLEARED => 'dc-pill-success',
            self::QUARANTINED_DISPOSED => 'dc-pill-critical',
            self::STORED_IN_INVENTORY => 'dc-pill-neutral',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::AWAITING_IMLTD => 'bi-hourglass-split',
            self::IMLTD_CLEARED => 'bi-shield-check',
            self::QUARANTINED_DISPOSED => 'bi-exclamation-octagon-fill',
            self::STORED_IN_INVENTORY => 'bi-box-seam-fill',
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

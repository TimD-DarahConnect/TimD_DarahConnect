<?php

namespace App\Enums;

enum BastHandoverStatus: string
{
    case ISSUED_AWAITING_SIGNATURE = 'issued_awaiting_signature';
    case SIGNED_COMPLETED = 'signed_completed';

    public function label(): string
    {
        return match ($this) {
            self::ISSUED_AWAITING_SIGNATURE => 'Menunggu Tanda Tangan Penerima',
            self::SIGNED_COMPLETED => 'Ditandatangani & Sah',
        };
    }

    public function pillClass(): string
    {
        return match ($this) {
            self::ISSUED_AWAITING_SIGNATURE => 'dc-pill-warning',
            self::SIGNED_COMPLETED => 'dc-pill-success',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::ISSUED_AWAITING_SIGNATURE => 'bi-pen-fill',
            self::SIGNED_COMPLETED => 'bi-patch-check-fill',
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

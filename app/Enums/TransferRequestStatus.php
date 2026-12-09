<?php

namespace App\Enums;

enum TransferRequestStatus: string
{
    case SUBMITTED = 'submitted';
    case AUTHORIZED = 'authorized';
    case IN_TRANSIT = 'in_transit';
    case RECEIVED = 'received';
    case REJECTED = 'rejected';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::SUBMITTED => 'Menunggu Otorisasi UDD',
            self::AUTHORIZED => 'Diotorisasi Logistik UDD',
            self::IN_TRANSIT => 'Dalam Pengiriman Coolbox',
            self::RECEIVED => 'Diterima Valid BDRS',
            self::REJECTED => 'Ditolak Logistik UDD',
            self::CANCELLED => 'Dibatalkan BDRS',
        };
    }

    public function pillClass(): string
    {
        return match ($this) {
            self::RECEIVED => 'dc-pill-success',
            self::SUBMITTED, self::IN_TRANSIT => 'dc-pill-warning',
            self::AUTHORIZED => 'dc-pill-neutral',
            self::REJECTED, self::CANCELLED => 'dc-pill-critical',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::SUBMITTED => 'bi-hourglass-split',
            self::AUTHORIZED => 'bi-shield-check',
            self::IN_TRANSIT => 'bi-truck',
            self::RECEIVED => 'bi-check-circle-fill',
            self::REJECTED => 'bi-x-octagon-fill',
            self::CANCELLED => 'bi-slash-circle',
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

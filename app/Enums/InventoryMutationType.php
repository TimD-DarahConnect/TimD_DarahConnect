<?php

namespace App\Enums;

enum InventoryMutationType: string
{
    case PATIENT_TRANSFUSION = 'patient_transfusion';
    case INTER_UDD_TRANSFER = 'inter_udd_transfer';
    case EXPIRED_DAMAGED = 'expired_damaged';
    case RESERVATION_HOLD = 'reservation_hold';
    case RESERVATION_RELEASE = 'reservation_release';
    case STOCK_INTAKE = 'stock_intake';

    public function label(): string
    {
        return match ($this) {
            self::PATIENT_TRANSFUSION => 'Pengeluaran Transfusi Pasien',
            self::INTER_UDD_TRANSFER => 'Transfer Distribusi Antar-Faskes',
            self::EXPIRED_DAMAGED => 'Afkir / Kedaluwarsa / Rusak',
            self::RESERVATION_HOLD => 'Reservasi Stok (Hold)',
            self::RESERVATION_RELEASE => 'Batal Reservasi (Kembali Tersedia)',
            self::STOCK_INTAKE => 'Registrasi Stok Masuk',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::PATIENT_TRANSFUSION => 'Transfusi Pasien',
            self::INTER_UDD_TRANSFER => 'Transfer Faskes',
            self::EXPIRED_DAMAGED => 'Afkir / Rusak',
            self::RESERVATION_HOLD => 'Reservasi',
            self::RESERVATION_RELEASE => 'Lepas Reservasi',
            self::STOCK_INTAKE => 'Stok Masuk',
        };
    }

    public function pillClass(): string
    {
        return match ($this) {
            self::PATIENT_TRANSFUSION => 'dc-pill-success',
            self::INTER_UDD_TRANSFER => 'dc-pill-warning',
            self::EXPIRED_DAMAGED => 'dc-pill-critical',
            self::RESERVATION_HOLD => 'dc-pill-neutral',
            self::RESERVATION_RELEASE, self::STOCK_INTAKE => 'dc-pill-success',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::PATIENT_TRANSFUSION => 'bi-heart-pulse-fill',
            self::INTER_UDD_TRANSFER => 'bi-truck',
            self::EXPIRED_DAMAGED => 'bi-trash3-fill',
            self::RESERVATION_HOLD => 'bi-bookmark-check-fill',
            self::RESERVATION_RELEASE => 'bi-arrow-counterclockwise',
            self::STOCK_INTAKE => 'bi-box-arrow-in-down',
        };
    }

    public function targetUnitStatus(): BloodUnitStatus
    {
        return match ($this) {
            self::PATIENT_TRANSFUSION, self::INTER_UDD_TRANSFER => BloodUnitStatus::DISPENSED,
            self::EXPIRED_DAMAGED => BloodUnitStatus::DISCARDED,
            self::RESERVATION_HOLD => BloodUnitStatus::RESERVED,
            self::RESERVATION_RELEASE, self::STOCK_INTAKE => BloodUnitStatus::AVAILABLE,
        };
    }

    /**
     * Mutation types selectable by logistics staff on the manual outflow/status mutation form.
     *
     * @return array<int, self>
     */
    public static function manualCases(): array
    {
        return [
            self::PATIENT_TRANSFUSION,
            self::INTER_UDD_TRANSFER,
            self::EXPIRED_DAMAGED,
            self::RESERVATION_HOLD,
            self::RESERVATION_RELEASE,
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function manualValues(): array
    {
        return array_map(fn (self $case): string => $case->value, self::manualCases());
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}

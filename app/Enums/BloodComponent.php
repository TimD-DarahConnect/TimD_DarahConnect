<?php

namespace App\Enums;

enum BloodComponent: string
{
    case PRC = 'PRC';
    case WB = 'WB';
    case TC = 'TC';
    case FFP = 'FFP';

    public function label(): string
    {
        return match ($this) {
            self::PRC => 'Packed Red Cells (PRC)',
            self::WB => 'Whole Blood (WB)',
            self::TC => 'Thrombocyte Concentrate (TC)',
            self::FFP => 'Fresh Frozen Plasma (FFP)',
        };
    }

    public function clinicalHint(): string
    {
        return match ($this) {
            self::PRC => 'Sel darah merah pekat untuk anemia berat atau kadar Hb rendah.',
            self::WB => 'Darah lengkap untuk pendarahan masif akut atau tindakan bedah besar.',
            self::TC => 'Konsentrat trombosit untuk DBD atau gangguan trombositopenia.',
            self::FFP => 'Plasma segar beku untuk gangguan faktor pembekuan darah.',
        };
    }

    /**
     * Standard shelf-life duration in days under proper blood bank cold-chain storage.
     */
    public function shelfLifeDays(): int
    {
        return match ($this) {
            self::PRC => 42,
            self::WB => 35,
            self::TC => 5,
            self::FFP => 365,
        };
    }

    /**
     * Minimum permitted cold-chain storage/transport temperature in Celsius.
     */
    public function storageTempMin(): float
    {
        return match ($this) {
            self::PRC, self::WB => 2.0,
            self::TC => 20.0,
            self::FFP => -30.0,
        };
    }

    /**
     * Maximum permitted cold-chain storage/transport temperature in Celsius.
     */
    public function storageTempMax(): float
    {
        return match ($this) {
            self::PRC, self::WB => 6.0,
            self::TC => 24.0,
            self::FFP => -18.0,
        };
    }

    public function storageTempLabel(): string
    {
        return match ($this) {
            self::PRC, self::WB => '2–6 °C (Blood Bank Refrigerator)',
            self::TC => '20–24 °C (Platelet Agitator)',
            self::FFP => '≤ -18 °C (Deep Freezer)',
        };
    }

    public function isTemperatureWithinRange(float $temperatureCelsius): bool
    {
        return $temperatureCelsius >= $this->storageTempMin()
            && $temperatureCelsius <= $this->storageTempMax();
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}

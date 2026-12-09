<?php

namespace Database\Seeders;

use App\Enums\BloodComponent;
use App\Enums\BloodType;
use App\Enums\BloodUnitStatus;
use App\Enums\Rhesus;
use App\Models\BloodUnit;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Database\Seeder;

class BloodInventorySeeder extends Seeder
{
    /**
     * Seed lab-cleared cold-chain blood inventory units across components (PRC, WB, TC, FFP)
     * for UDD PMI Kota Bandung with realistic FEFO expiry dates.
     */
    public function run(): void
    {
        $uddBandung = Facility::where('code', 'UDD-BDG-01')->first() ?? Facility::udd()->first();
        $recorder = User::where('email', 'udd.bandung@darahconnect.id')->first();

        if (! $uddBandung || ! $recorder) {
            return;
        }

        $samples = [
            [
                'bag_barcode' => 'DC-BAG-SEED01',
                'blood_type' => BloodType::O->value,
                'rhesus' => Rhesus::POSITIVE->value,
                'component_type' => BloodComponent::PRC->value,
                'volume_ml' => 250,
                'collection_date' => today()->subDays(4)->toDateString(),
                'expires_at' => today()->addDays(38)->toDateString(),
                'storage_unit_code' => 'REF-PRC-01 / Rak A1',
                'storage_temperature_c' => 4.2,
                'imltd_lab_ref' => 'IMLTD-BDG-2026-0101',
                'status' => BloodUnitStatus::AVAILABLE->value,
            ],
            [
                'bag_barcode' => 'DC-BAG-SEED02',
                'blood_type' => BloodType::O->value,
                'rhesus' => Rhesus::POSITIVE->value,
                'component_type' => BloodComponent::PRC->value,
                'volume_ml' => 250,
                'collection_date' => today()->subDays(2)->toDateString(),
                'expires_at' => today()->addDays(40)->toDateString(),
                'storage_unit_code' => 'REF-PRC-01 / Rak A1',
                'storage_temperature_c' => 4.0,
                'imltd_lab_ref' => 'IMLTD-BDG-2026-0102',
                'status' => BloodUnitStatus::AVAILABLE->value,
            ],
            [
                'bag_barcode' => 'DC-BAG-SEED03',
                'blood_type' => BloodType::A->value,
                'rhesus' => Rhesus::POSITIVE->value,
                'component_type' => BloodComponent::PRC->value,
                'volume_ml' => 250,
                'collection_date' => today()->subDays(5)->toDateString(),
                'expires_at' => today()->addDays(37)->toDateString(),
                'storage_unit_code' => 'REF-PRC-01 / Rak A2',
                'storage_temperature_c' => 3.8,
                'imltd_lab_ref' => 'IMLTD-BDG-2026-0103',
                'status' => BloodUnitStatus::AVAILABLE->value,
            ],
            [
                'bag_barcode' => 'DC-BAG-SEED04',
                'blood_type' => BloodType::B->value,
                'rhesus' => Rhesus::POSITIVE->value,
                'component_type' => BloodComponent::PRC->value,
                'volume_ml' => 250,
                'collection_date' => today()->subDays(6)->toDateString(),
                'expires_at' => today()->addDays(36)->toDateString(),
                'storage_unit_code' => 'REF-PRC-01 / Rak B1',
                'storage_temperature_c' => 4.1,
                'imltd_lab_ref' => 'IMLTD-BDG-2026-0104',
                'status' => BloodUnitStatus::AVAILABLE->value,
            ],
            [
                'bag_barcode' => 'DC-BAG-SEED05',
                'blood_type' => BloodType::O->value,
                'rhesus' => Rhesus::NEGATIVE->value,
                'component_type' => BloodComponent::PRC->value,
                'volume_ml' => 250,
                'collection_date' => today()->subDays(3)->toDateString(),
                'expires_at' => today()->addDays(39)->toDateString(),
                'storage_unit_code' => 'REF-PRC-02 / Rak Khusus Rh-',
                'storage_temperature_c' => 4.0,
                'imltd_lab_ref' => 'IMLTD-BDG-2026-0105',
                'status' => BloodUnitStatus::AVAILABLE->value,
            ],
            [
                'bag_barcode' => 'DC-BAG-SEED06',
                'blood_type' => BloodType::A->value,
                'rhesus' => Rhesus::POSITIVE->value,
                'component_type' => BloodComponent::WB->value,
                'volume_ml' => 350,
                'collection_date' => today()->subDays(3)->toDateString(),
                'expires_at' => today()->addDays(32)->toDateString(),
                'storage_unit_code' => 'REF-WB-01 / Rak C1',
                'storage_temperature_c' => 4.4,
                'imltd_lab_ref' => 'IMLTD-BDG-2026-0106',
                'status' => BloodUnitStatus::AVAILABLE->value,
            ],
            [
                'bag_barcode' => 'DC-BAG-SEED07',
                'blood_type' => BloodType::O->value,
                'rhesus' => Rhesus::POSITIVE->value,
                'component_type' => BloodComponent::WB->value,
                'volume_ml' => 450,
                'collection_date' => today()->subDays(1)->toDateString(),
                'expires_at' => today()->addDays(34)->toDateString(),
                'storage_unit_code' => 'REF-WB-01 / Rak C2',
                'storage_temperature_c' => 4.1,
                'imltd_lab_ref' => 'IMLTD-BDG-2026-0107',
                'status' => BloodUnitStatus::AVAILABLE->value,
            ],
            [
                'bag_barcode' => 'DC-BAG-SEED08',
                'blood_type' => BloodType::A->value,
                'rhesus' => Rhesus::POSITIVE->value,
                'component_type' => BloodComponent::TC->value,
                'volume_ml' => 50,
                'collection_date' => today()->subDays(2)->toDateString(),
                'expires_at' => today()->addDays(3)->toDateString(),
                'storage_unit_code' => 'AGT-TC-01 / Agitator Tray 1',
                'storage_temperature_c' => 22.0,
                'imltd_lab_ref' => 'IMLTD-BDG-2026-0108',
                'status' => BloodUnitStatus::AVAILABLE->value,
            ],
            [
                'bag_barcode' => 'DC-BAG-SEED09',
                'blood_type' => BloodType::B->value,
                'rhesus' => Rhesus::POSITIVE->value,
                'component_type' => BloodComponent::TC->value,
                'volume_ml' => 50,
                'collection_date' => today()->subDays(3)->toDateString(),
                'expires_at' => today()->addDays(2)->toDateString(),
                'storage_unit_code' => 'AGT-TC-01 / Agitator Tray 2',
                'storage_temperature_c' => 22.4,
                'imltd_lab_ref' => 'IMLTD-BDG-2026-0109',
                'status' => BloodUnitStatus::AVAILABLE->value,
            ],
            [
                'bag_barcode' => 'DC-BAG-SEED10',
                'blood_type' => BloodType::AB->value,
                'rhesus' => Rhesus::POSITIVE->value,
                'component_type' => BloodComponent::FFP->value,
                'volume_ml' => 200,
                'collection_date' => today()->subDays(10)->toDateString(),
                'expires_at' => today()->addDays(355)->toDateString(),
                'storage_unit_code' => 'FRZ-FFP-01 / Box Plasma B',
                'storage_temperature_c' => -24.5,
                'imltd_lab_ref' => 'IMLTD-BDG-2026-0110',
                'status' => BloodUnitStatus::AVAILABLE->value,
            ],
        ];

        foreach ($samples as $sample) {
            BloodUnit::updateOrCreate(
                ['bag_barcode' => $sample['bag_barcode']],
                array_merge($sample, [
                    'facility_id' => $uddBandung->id,
                    'recorded_by' => $recorder->id,
                    'notes' => 'Lolos uji saring IMLTD Non-Reaktif (HIV, HBsAg, Anti-HCV, Sifilis) & terverifikasi rantai dingin.',
                    'stored_at' => now()->subHours(4),
                ])
            );
        }
    }
}

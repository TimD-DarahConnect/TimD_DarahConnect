<?php

namespace Database\Seeders;

use App\Enums\BloodComponent;
use App\Enums\BloodType;
use App\Enums\Rhesus;
use App\Enums\TransferRequestStatus;
use App\Enums\UrgencyLevel;
use App\Models\BloodTransferRequest;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Database\Seeder;

class InterFacilityTransferSeeder extends Seeder
{
    /**
     * Seed sample official Surat Permintaan Darah (SPD) transfer requests from BDRS RSHS Bandung
     * to UDD PMI Kota Bandung so hospital BDRS & UDD logistics queues are testable immediately.
     */
    public function run(): void
    {
        $bdrsStaff = User::where('email', 'bdrs.rshs@darahconnect.id')->first();
        $rshs = Facility::where('code', 'RS-BDG-01')->first() ?? Facility::hospitals()->first();
        $uddBandung = Facility::where('code', 'UDD-BDG-01')->first() ?? Facility::udd()->first();

        if (! $bdrsStaff || ! $rshs || ! $uddBandung) {
            return;
        }

        $spd1 = BloodTransferRequest::updateOrCreate(
            ['spd_number' => 'SPD-SEED-001'],
            [
                'requesting_facility_id' => $rshs->id,
                'target_udd_facility_id' => $uddBandung->id,
                'requested_by' => $bdrsStaff->id,
                'urgency_level' => UrgencyLevel::URGENT->value,
                'needed_at' => now()->addHours(6),
                'clinical_purpose' => 'Droping Buffer Stok Bank Darah ICU & Instalasi Bedah Sentral (IBS)',
                'request_notes' => 'Mohon disiapkan coolbox terkalibrasi 2–6 °C dengan ice pack terpisah dari dinding kantong.',
                'status' => TransferRequestStatus::SUBMITTED->value,
                'submitted_at' => now()->subMinutes(50),
            ]
        );

        $spd1->items()->updateOrCreate(
            [
                'blood_type' => BloodType::O->value,
                'rhesus' => Rhesus::POSITIVE->value,
                'component_type' => BloodComponent::PRC->value,
            ],
            [
                'quantity_requested' => 2,
                'item_notes' => 'Prioritas sisa umur simpan > 14 hari untuk pasien bedah.',
            ]
        );

        $spd1->items()->updateOrCreate(
            [
                'blood_type' => BloodType::A->value,
                'rhesus' => Rhesus::POSITIVE->value,
                'component_type' => BloodComponent::PRC->value,
            ],
            [
                'quantity_requested' => 1,
                'item_notes' => 'Stok cadangan ruang HCU.',
            ]
        );

        $spd2 = BloodTransferRequest::updateOrCreate(
            ['spd_number' => 'SPD-SEED-002'],
            [
                'requesting_facility_id' => $rshs->id,
                'target_udd_facility_id' => $uddBandung->id,
                'requested_by' => $bdrsStaff->id,
                'urgency_level' => UrgencyLevel::CRITICAL->value,
                'needed_at' => now()->addHours(4),
                'clinical_purpose' => 'Kebutuhan Trombosit Pasien DBD Derajat III Bangsal Anak',
                'request_notes' => 'Transportasi trombosit wajib suhu ruang terkendali 20–24 °C tanpa es.',
                'status' => TransferRequestStatus::SUBMITTED->value,
                'submitted_at' => now()->subMinutes(20),
            ]
        );

        $spd2->items()->updateOrCreate(
            [
                'blood_type' => BloodType::A->value,
                'rhesus' => Rhesus::POSITIVE->value,
                'component_type' => BloodComponent::TC->value,
            ],
            [
                'quantity_requested' => 1,
                'item_notes' => 'Dibutuhkan segera untuk transfusi trombosit.',
            ]
        );
    }
}

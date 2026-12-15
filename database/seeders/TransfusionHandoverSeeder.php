<?php

namespace Database\Seeders;

use App\Enums\BastHandoverStatus;
use App\Enums\BloodUnitStatus;
use App\Enums\CrossmatchResult;
use App\Models\BastHandover;
use App\Models\BloodRequest;
use App\Models\BloodUnit;
use App\Models\CrossmatchTest;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class TransfusionHandoverSeeder extends Seeder
{
    /**
     * Seed sample compatible crossmatch tests and an official signed digital BAST handover
     * so BDRS crossmatch, BAST digital signature, and PDF export flows are immediately testable.
     */
    public function run(): void
    {
        $bdrsStaff = User::where('email', 'bdrs.rshs@darahconnect.id')->first()
            ?? User::where('email', 'udd.bandung@darahconnect.id')->first();
        $seeker = User::where('email', 'pencari@darahconnect.id')->first();
        $activeRequest = BloodRequest::where('request_code', 'DC-REQ-SEED02')->first();
        $matchingUnit = BloodUnit::where('bag_barcode', 'DC-BAG-SEED01')->first();

        if (! $bdrsStaff || ! $activeRequest || ! $matchingUnit) {
            return;
        }

        $facilityId = $bdrsStaff->facility_id
            ?? $activeRequest->facility_id
            ?? Facility::hospitals()->value('id');

        if (! $facilityId) {
            return;
        }

        // 1. Compatible crossmatch awaiting BAST issuance
        $crossmatch = CrossmatchTest::updateOrCreate(
            ['crossmatch_code' => 'DC-XMT-SEED01'],
            [
                'blood_request_id' => $activeRequest->id,
                'blood_unit_id' => $matchingUnit->id,
                'facility_id' => $facilityId,
                'tested_by' => $bdrsStaff->id,
                'patient_sample_code' => 'EDTA-RSHS-261205-01',
                'test_method' => CrossmatchTest::METHOD_GEL_CARD,
                'abo_rh_compatible' => true,
                'major_phase' => 'negative',
                'minor_phase' => 'negative',
                'auto_control' => 'negative',
                'direct_coombs' => 'negative',
                'result' => CrossmatchResult::COMPATIBLE->value,
                'evaluation_reasons' => [],
                'lab_notes' => 'Uji silang serasi metode Gel Card LISS/AHG tidak menunjukkan aglutinasi maupun hemolisis pada semua fase. Siap serah terima BAST.',
                'tested_at' => now()->subMinutes(45),
            ]
        );

        if ($crossmatch->isCompatible() && $matchingUnit->status === BloodUnitStatus::AVAILABLE) {
            $matchingUnit->update([
                'status' => BloodUnitStatus::RESERVED->value,
            ]);
        }

        // 2. Completed crossmatch paired with a signed digital BAST handover (ready for PDF preview)
        $dispensedUnit = BloodUnit::where('bag_barcode', 'DC-BAG-SEED11')->first();
        if ($dispensedUnit && Schema::hasTable('bast_handovers')) {
            $completedCrossmatch = CrossmatchTest::updateOrCreate(
                ['crossmatch_code' => 'DC-XMT-SEED02'],
                [
                    'blood_request_id' => $activeRequest->id,
                    'blood_unit_id' => $dispensedUnit->id,
                    'facility_id' => $facilityId,
                    'tested_by' => $bdrsStaff->id,
                    'patient_sample_code' => 'EDTA-RSHS-261205-02',
                    'test_method' => CrossmatchTest::METHOD_GEL_CARD,
                    'abo_rh_compatible' => true,
                    'major_phase' => 'negative',
                    'minor_phase' => 'negative',
                    'auto_control' => 'negative',
                    'direct_coombs' => 'negative',
                    'result' => CrossmatchResult::COMPATIBLE->value,
                    'evaluation_reasons' => [],
                    'lab_notes' => 'Kompatibel penuh tanpa reaksi silang pada fase mayor, minor, auto-control, dan DCT.',
                    'tested_at' => now()->subHours(7),
                ]
            );

            BastHandover::updateOrCreate(
                ['bast_number' => 'BAST-SEED-001'],
                [
                    'verification_hash' => hash('sha256', 'BAST-SEED-001|DC-BAG-SEED11|DARAHCONNECT'),
                    'crossmatch_test_id' => $completedCrossmatch->id,
                    'blood_request_id' => $activeRequest->id,
                    'blood_unit_id' => $dispensedUnit->id,
                    'facility_id' => $facilityId,
                    'handed_over_by' => $bdrsStaff->id,
                    'confirmed_by_user_id' => $seeker?->id ?? $bdrsStaff->id,
                    'recipient_name' => $seeker?->name ?? 'Perwakilan Keluarga Pasien',
                    'recipient_relationship' => 'Keluarga Pasien',
                    'recipient_id_number' => '3273011205920004',
                    'recipient_phone' => $seeker?->phone ?? '081234567890',
                    'handover_temperature_c' => 4.3,
                    'bag_visual_ok' => true,
                    'handover_notes' => 'Kantong darah diterima utuh, tidak hemolisis, suhu rantai dingin sesuai standar (4.3 °C), siap langsung ditransfusikan di ruang rawat.',
                    'status' => BastHandoverStatus::SIGNED_COMPLETED->value,
                    'staff_signed_at' => now()->subHours(6),
                    'recipient_signed_at' => now()->subHours(6)->addMinutes(5),
                ]
            );
        }
    }
}

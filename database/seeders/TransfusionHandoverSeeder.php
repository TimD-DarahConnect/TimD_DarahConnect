<?php

namespace Database\Seeders;

use App\Enums\BloodUnitStatus;
use App\Enums\CrossmatchResult;
use App\Models\BloodRequest;
use App\Models\BloodUnit;
use App\Models\CrossmatchTest;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Database\Seeder;

class TransfusionHandoverSeeder extends Seeder
{
    /**
     * Seed a sample compatible crossmatch test linking an active O+ PRC patient request
     * with a matching O+ PRC inventory bag so BDRS crossmatch & BAST flows are testable immediately.
     */
    public function run(): void
    {
        $bdrsStaff = User::where('email', 'bdrs.rshs@darahconnect.id')->first()
            ?? User::where('email', 'udd.bandung@darahconnect.id')->first();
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
    }
}

<?php

namespace Tests\Browser\Concerns;

use App\Enums\BastHandoverStatus;
use App\Enums\BloodComponent;
use App\Enums\BloodType;
use App\Enums\BloodUnitStatus;
use App\Enums\Rhesus;
use App\Models\BastHandover;
use App\Models\BloodUnit;
use App\Models\CrossmatchTest;
use App\Models\User;

trait InteractsWithHandoverDuskData
{
    /**
     * Create an available O+ PRC blood unit belonging to the given staff's facility.
     */
    protected function createAvailableDuskUnit(User $staff, string $barcode, string $storageCode = 'BDRS-PRC-01'): BloodUnit
    {
        return BloodUnit::create([
            'bag_barcode' => $barcode,
            'facility_id' => $staff->facility_id,
            'recorded_by' => $staff->id,
            'blood_type' => BloodType::O->value,
            'rhesus' => Rhesus::POSITIVE->value,
            'component_type' => BloodComponent::PRC->value,
            'volume_ml' => 250,
            'collection_date' => today()->subDays(3)->toDateString(),
            'expires_at' => today()->addDays(25)->toDateString(),
            'storage_unit_code' => $storageCode,
            'storage_temperature_c' => 4.0,
            'imltd_lab_ref' => 'IMLTD-DUSK-001',
            'status' => BloodUnitStatus::AVAILABLE->value,
        ]);
    }

    /**
     * Create an awaiting-signature BAST record for the given crossmatch and recipient.
     */
    protected function createAwaitingSignatureBast(CrossmatchTest $crossmatch, User $staff, string $recipientName): BastHandover
    {
        return BastHandover::create([
            'crossmatch_test_id' => $crossmatch->id,
            'blood_request_id' => $crossmatch->blood_request_id,
            'blood_unit_id' => $crossmatch->blood_unit_id,
            'facility_id' => $crossmatch->facility_id,
            'handed_over_by' => $staff->id,
            'recipient_name' => $recipientName,
            'recipient_relationship' => 'Keluarga Pasien',
            'handover_temperature_c' => 4.2,
            'bag_visual_ok' => true,
            'status' => BastHandoverStatus::ISSUED_AWAITING_SIGNATURE->value,
        ]);
    }
}

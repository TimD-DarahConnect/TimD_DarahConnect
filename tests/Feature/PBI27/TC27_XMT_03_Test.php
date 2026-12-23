<?php

namespace Tests\Feature\PBI27;

use App\Enums\BloodUnitStatus;
use App\Models\CrossmatchTest;
use Tests\Feature\Concerns\InteractsWithAnieTestData;
use Tests\TestCase;

class TC27_XMT_03_Test extends TestCase
{
    use InteractsWithAnieTestData;

    /**
     * TC27_XMT_03: Proteksi peran non-faskes (403) dan penolakan kantong yang sudah reserved/kedaluwarsa.
     */
    public function test_TC27_XMT_03_proteksi_peran_non_faskes_dan_penolakan_kantong_tidak_tersedia(): void
    {
        $bloodRequest = $this->createBloodRequest();
        $reservedUnit = $this->createBloodUnit([
            'bag_barcode' => 'DC-BAG-RES01',
            'status' => BloodUnitStatus::RESERVED->value,
        ]);

        $this->actingAs($this->donorUser)
            ->get(route('handovers.crossmatches.index'))
            ->assertForbidden();

        $this->actingAs($this->donorUser)
            ->post(route('handovers.crossmatches.store'), [
                'blood_request_id' => $bloodRequest->id,
                'blood_unit_id' => $reservedUnit->id,
                'patient_sample_code' => 'EDTA-403-01',
                'test_method' => CrossmatchTest::METHOD_GEL_CARD,
                'major_phase' => 'negative',
                'minor_phase' => 'negative',
                'auto_control' => 'negative',
                'direct_coombs' => 'negative',
            ])->assertForbidden();

        $this->actingAs($this->hospitalStaff)
            ->from(route('handovers.crossmatches.create'))
            ->post(route('handovers.crossmatches.store'), [
                'blood_request_id' => $bloodRequest->id,
                'blood_unit_id' => $reservedUnit->id,
                'patient_sample_code' => 'EDTA-RES-01',
                'test_method' => CrossmatchTest::METHOD_GEL_CARD,
                'major_phase' => 'negative',
                'minor_phase' => 'negative',
                'auto_control' => 'negative',
                'direct_coombs' => 'negative',
            ])
            ->assertRedirect(route('handovers.crossmatches.create'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('crossmatch_tests', 0);
    }
}

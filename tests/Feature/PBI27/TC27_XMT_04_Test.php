<?php

namespace Tests\Feature\PBI27;

use App\Enums\BloodUnitStatus;
use App\Models\CrossmatchTest;
use Tests\Feature\Concerns\InteractsWithAnieTestData;
use Tests\TestCase;

class TC27_XMT_04_Test extends TestCase
{
    use InteractsWithAnieTestData;

    /**
     * TC27_XMT_04: Validasi batas panjang kode sampel (< 4 atau > 48 karakter) dan parameter wajib uji.
     */
    public function test_TC27_XMT_04_validasi_batas_kode_sampel_dan_metode_uji_crossmatch(): void
    {
        $bloodRequest = $this->createBloodRequest();
        $bloodUnit = $this->createBloodUnit();

        $this->actingAs($this->hospitalStaff)
            ->from(route('handovers.crossmatches.create'))
            ->post(route('handovers.crossmatches.store'), [
                'blood_request_id' => $bloodRequest->id,
                'blood_unit_id' => $bloodUnit->id,
                'patient_sample_code' => 'AB',
                'test_method' => 'invalid_method',
                'major_phase' => 'negative',
                'minor_phase' => 'negative',
                'auto_control' => 'negative',
                'direct_coombs' => 'negative',
            ])
            ->assertRedirect(route('handovers.crossmatches.create'))
            ->assertSessionHasErrors(['patient_sample_code', 'test_method']);

        $this->actingAs($this->hospitalStaff)
            ->from(route('handovers.crossmatches.create'))
            ->post(route('handovers.crossmatches.store'), [
                'blood_request_id' => $bloodRequest->id,
                'blood_unit_id' => $bloodUnit->id,
                'patient_sample_code' => str_repeat('X', 49),
                'test_method' => CrossmatchTest::METHOD_GEL_CARD,
                'major_phase' => 'negative',
                'minor_phase' => 'negative',
                'auto_control' => 'negative',
                'direct_coombs' => 'negative',
            ])
            ->assertRedirect(route('handovers.crossmatches.create'))
            ->assertSessionHasErrors(['patient_sample_code']);

        $this->assertDatabaseCount('crossmatch_tests', 0);
        $this->assertSame(BloodUnitStatus::AVAILABLE, $bloodUnit->fresh()->status);
    }
}

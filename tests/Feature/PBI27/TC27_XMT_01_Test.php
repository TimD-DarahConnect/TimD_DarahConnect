<?php

namespace Tests\Feature\PBI27;

use App\Enums\BloodUnitStatus;
use App\Enums\CrossmatchResult;
use App\Models\CrossmatchTest;
use Tests\Feature\Concerns\InteractsWithAnieTestData;
use Tests\TestCase;

class TC27_XMT_01_Test extends TestCase
{
    use InteractsWithAnieTestData;

    /**
     * TC27_XMT_01: Pencatatan crossmatch kompatibel (4 fase Negatif) dan reservasi otomatis kantong darah.
     */
    public function test_TC27_XMT_01_crossmatch_kompatibel_menyimpan_hasil_dan_mereservasi_kantong(): void
    {
        $bloodRequest = $this->createBloodRequest(['request_code' => 'DC-REQ-SEED02']);
        $bloodUnit = $this->createBloodUnit(['bag_barcode' => 'DC-BAG-XMT01']);

        $this->actingAs($this->hospitalStaff)
            ->get(route('handovers.crossmatches.create'))
            ->assertOk();

        $response = $this->actingAs($this->hospitalStaff)
            ->post(route('handovers.crossmatches.store'), [
                'blood_request_id' => $bloodRequest->id,
                'blood_unit_id' => $bloodUnit->id,
                'patient_sample_code' => 'edta-2026-01',
                'test_method' => CrossmatchTest::METHOD_GEL_CARD,
                'major_phase' => 'negative',
                'minor_phase' => 'negative',
                'auto_control' => 'negative',
                'direct_coombs' => 'negative',
                'lab_notes' => 'Seluruh fase serologis negatif dan kompatibel.',
            ]);

        $crossmatch = CrossmatchTest::where('blood_unit_id', $bloodUnit->id)->firstOrFail();

        $response->assertRedirect(route('handovers.crossmatches.show', $crossmatch))
            ->assertSessionHas('success');

        $this->assertSame(CrossmatchResult::COMPATIBLE, $crossmatch->result);
        $this->assertSame('EDTA-2026-01', $crossmatch->patient_sample_code);
        $this->assertSame(BloodUnitStatus::RESERVED, $bloodUnit->fresh()->status);

        $this->actingAs($this->hospitalStaff)
            ->get(route('handovers.crossmatches.index'))
            ->assertOk()
            ->assertSee($crossmatch->crossmatch_code)
            ->assertSee('Kompatibel')
            ->assertSee('Terbitkan BAST');
    }
}

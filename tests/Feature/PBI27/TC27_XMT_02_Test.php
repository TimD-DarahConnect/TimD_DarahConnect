<?php

namespace Tests\Feature\PBI27;

use App\Enums\BloodType;
use App\Enums\BloodUnitStatus;
use App\Enums\CrossmatchResult;
use App\Enums\Rhesus;
use App\Models\CrossmatchTest;
use Tests\Feature\Concerns\InteractsWithAnieTestData;
use Tests\TestCase;

class TC27_XMT_02_Test extends TestCase
{
    use InteractsWithAnieTestData;

    /**
     * TC27_XMT_02: Penahanan otomatis saat Fase Mayor Positif 2+ atau golongan darah tidak kompatibel.
     */
    public function test_TC27_XMT_02_hasil_inkompatibel_menahan_kantong_tetap_available_dan_blokir_bast(): void
    {
        $bloodRequest = $this->createBloodRequest([
            'blood_type' => BloodType::O->value,
            'rhesus' => Rhesus::POSITIVE->value,
        ]);
        $compatibleBag = $this->createBloodUnit(['bag_barcode' => 'DC-BAG-INC01']);

        $response = $this->actingAs($this->hospitalStaff)
            ->post(route('handovers.crossmatches.store'), [
                'blood_request_id' => $bloodRequest->id,
                'blood_unit_id' => $compatibleBag->id,
                'patient_sample_code' => 'EDTA-INC-01',
                'test_method' => CrossmatchTest::METHOD_GEL_CARD,
                'major_phase' => '2+',
                'minor_phase' => 'negative',
                'auto_control' => 'negative',
                'direct_coombs' => 'negative',
            ]);

        $crossmatch = CrossmatchTest::where('blood_unit_id', $compatibleBag->id)->firstOrFail();

        $response->assertRedirect(route('handovers.crossmatches.show', $crossmatch))
            ->assertSessionHas('warning');

        $this->assertSame(CrossmatchResult::INCOMPATIBLE, $crossmatch->result);
        $this->assertSame(BloodUnitStatus::AVAILABLE, $compatibleBag->fresh()->status);

        $this->actingAs($this->hospitalStaff)
            ->get(route('handovers.crossmatches.show', $crossmatch))
            ->assertOk()
            ->assertSee('Inkompatibel')
            ->assertDontSee('Terbitkan BAST');

        $incompatibleGroupBag = $this->createBloodUnit([
            'bag_barcode' => 'DC-BAG-AB01',
            'blood_type' => BloodType::AB->value,
        ]);

        $this->actingAs($this->hospitalStaff)
            ->post(route('handovers.crossmatches.store'), [
                'blood_request_id' => $bloodRequest->id,
                'blood_unit_id' => $incompatibleGroupBag->id,
                'patient_sample_code' => 'EDTA-INC-02',
                'test_method' => CrossmatchTest::METHOD_TUBE_AHG,
                'major_phase' => 'negative',
                'minor_phase' => 'negative',
                'auto_control' => 'negative',
                'direct_coombs' => 'negative',
            ])->assertRedirect();

        $groupCrossmatch = CrossmatchTest::where('blood_unit_id', $incompatibleGroupBag->id)->firstOrFail();
        $this->assertSame(CrossmatchResult::INCOMPATIBLE, $groupCrossmatch->result);
        $this->assertFalse($groupCrossmatch->abo_rh_compatible);
        $this->assertSame(BloodUnitStatus::AVAILABLE, $incompatibleGroupBag->fresh()->status);
    }
}

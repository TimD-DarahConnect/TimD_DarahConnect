<?php

namespace Tests\Feature\PBI28;

use App\Enums\BloodUnitStatus;
use App\Enums\CrossmatchResult;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Concerns\InteractsWithAnieTestData;
use Tests\TestCase;

class TC28_BST_03_Test extends TestCase
{
    use InteractsWithAnieTestData;

    /**
     * TC28_BST_03: Validasi rentang suhu (-40..40 °C), kewajiban inspeksi fisik, dan pencegahan double-BAST.
     */
    public function test_TC28_BST_03_validasi_batas_suhu_inspeksi_fisik_dan_pencegahan_double_bast(): void
    {
        $bloodRequest = $this->createBloodRequest();
        $reservedUnit = $this->createBloodUnit(['status' => BloodUnitStatus::RESERVED->value]);
        $compatibleXmt = $this->createCrossmatchTest($bloodRequest, $reservedUnit);

        $this->actingAs($this->hospitalStaff)
            ->from(route('handovers.bast.create'))
            ->post(route('handovers.bast.store'), [
                'crossmatch_test_id' => $compatibleXmt->id,
                'recipient_name' => 'Nadia Maharani',
                'recipient_relationship' => 'Keluarga Pasien',
                'handover_temperature_c' => 45,
            ])
            ->assertRedirect(route('handovers.bast.create'))
            ->assertSessionHasErrors(['handover_temperature_c', 'bag_visual_ok']);

        $this->assertDatabaseCount('bast_handovers', 0);

        $this->createBastHandover($compatibleXmt);

        $this->withoutExceptionHandling();
        try {
            $this->actingAs($this->hospitalStaff)->post(route('handovers.bast.store'), [
                'crossmatch_test_id' => $compatibleXmt->id,
                'recipient_name' => 'Nadia Maharani',
                'recipient_relationship' => 'Keluarga Pasien',
                'handover_temperature_c' => 4.2,
                'bag_visual_ok' => '1',
            ]);
            $this->fail('Expected ValidationException for duplicate BAST issuance.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('crossmatch_test_id', $e->errors());
        } finally {
            $this->withExceptionHandling();
        }

        $availableUnit = $this->createBloodUnit(['status' => BloodUnitStatus::AVAILABLE->value]);
        $incompatibleXmt = $this->createCrossmatchTest($bloodRequest, $availableUnit, [
            'result' => CrossmatchResult::INCOMPATIBLE->value,
        ]);

        $this->actingAs($this->hospitalStaff)
            ->from(route('handovers.bast.create'))
            ->post(route('handovers.bast.store'), [
                'crossmatch_test_id' => $incompatibleXmt->id,
                'recipient_name' => 'Nadia Maharani',
                'recipient_relationship' => 'Keluarga Pasien',
                'handover_temperature_c' => 4.0,
                'bag_visual_ok' => '1',
            ])
            ->assertSessionHasErrors(['crossmatch_test_id']);
    }
}

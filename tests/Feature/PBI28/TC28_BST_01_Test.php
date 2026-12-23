<?php

namespace Tests\Feature\PBI28;

use App\Enums\BastHandoverStatus;
use App\Enums\BloodUnitStatus;
use App\Enums\InventoryMutationType;
use App\Models\BastHandover;
use Tests\Feature\Concerns\InteractsWithAnieTestData;
use Tests\TestCase;

class TC28_BST_01_Test extends TestCase
{
    use InteractsWithAnieTestData;

    /**
     * TC28_BST_01: Penerbitan BAST digital dari crossmatch kompatibel, pengurangan stok atomik, & unduh PDF QR.
     */
    public function test_TC28_BST_01_penerbitan_bast_digital_mendispense_kantong_dan_menghasilkan_pdf(): void
    {
        $bloodRequest = $this->createBloodRequest(['request_code' => 'DC-REQ-SEED02']);
        $reservedUnit = $this->createBloodUnit([
            'bag_barcode' => 'DC-BAG-SEED01',
            'status' => BloodUnitStatus::RESERVED->value,
        ]);
        $compatibleXmt = $this->createCrossmatchTest($bloodRequest, $reservedUnit, [
            'crossmatch_code' => 'DC-XMT-SEED01',
        ]);

        $this->actingAs($this->hospitalStaff)
            ->get(route('handovers.bast.create', ['crossmatch_id' => $compatibleXmt->id]))
            ->assertOk()
            ->assertSee($compatibleXmt->crossmatch_code);

        $response = $this->actingAs($this->hospitalStaff)
            ->post(route('handovers.bast.store'), [
                'crossmatch_test_id' => $compatibleXmt->id,
                'recipient_name' => 'Nadia Maharani',
                'recipient_relationship' => 'Keluarga Pasien',
                'recipient_phone' => '081211110006',
                'handover_temperature_c' => 4.2,
                'bag_visual_ok' => '1',
                'handover_notes' => 'Kantong utuh dan rantai dingin terjaga.',
            ]);

        $bast = BastHandover::where('crossmatch_test_id', $compatibleXmt->id)->firstOrFail();

        $response->assertRedirect(route('handovers.bast.show', $bast))
            ->assertSessionHas('success');

        $this->assertSame(BastHandoverStatus::ISSUED_AWAITING_SIGNATURE, $bast->status);
        $this->assertSame(BloodUnitStatus::DISPENSED, $reservedUnit->fresh()->status);

        $this->assertDatabaseHas('inventory_mutations', [
            'blood_unit_id' => $reservedUnit->id,
            'mutation_type' => InventoryMutationType::PATIENT_TRANSFUSION->value,
        ]);

        $pdfResponse = $this->actingAs($this->hospitalStaff)
            ->get(route('handovers.bast.pdf', $bast));

        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
    }
}

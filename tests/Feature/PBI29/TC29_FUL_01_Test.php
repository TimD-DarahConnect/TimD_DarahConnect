<?php

namespace Tests\Feature\PBI29;

use App\Enums\BloodRequestStatus;
use App\Enums\BloodUnitStatus;
use Tests\Feature\Concerns\InteractsWithAnieTestData;
use Tests\TestCase;

class TC29_FUL_01_Test extends TestCase
{
    use InteractsWithAnieTestData;

    /**
     * TC29_FUL_01: Pembaruan status pemenuhan parsial (1/2 kantong / 50%) tanpa menutup kasus.
     */
    public function test_TC29_FUL_01_sinkronisasi_pemenuhan_parsial_mempertahankan_status_active(): void
    {
        $bloodRequest = $this->createBloodRequest([
            'request_code' => 'DC-REQ-SEED02',
            'bags_needed' => 2,
            'bags_fulfilled' => 0,
        ]);

        $unit1 = $this->createBloodUnit(['status' => BloodUnitStatus::DISPENSED->value]);
        $xmt1 = $this->createCrossmatchTest($bloodRequest, $unit1);
        $this->createBastHandover($xmt1);

        $this->actingAs($this->hospitalStaff)
            ->post(route('handovers.fulfillment.sync', $bloodRequest))
            ->assertRedirect(route('handovers.fulfillment.show', $bloodRequest))
            ->assertSessionHas('success');

        $fresh = $bloodRequest->fresh();
        $this->assertSame(1, $fresh->bags_fulfilled);
        $this->assertSame(BloodRequestStatus::ACTIVE, $fresh->status);

        $this->actingAs($this->hospitalStaff)
            ->get(route('handovers.fulfillment.index'))
            ->assertOk()
            ->assertSee($bloodRequest->request_code)
            ->assertSee('1/2');
    }
}

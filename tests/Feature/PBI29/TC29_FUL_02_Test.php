<?php

namespace Tests\Feature\PBI29;

use App\Enums\BloodRequestStatus;
use App\Enums\BloodUnitStatus;
use Tests\Feature\Concerns\InteractsWithAnieTestData;
use Tests\TestCase;

class TC29_FUL_02_Test extends TestCase
{
    use InteractsWithAnieTestData;

    /**
     * TC29_FUL_02: Auto-close otomatis ke status fulfilled saat 2/2 kantong (100%) terpenuhi.
     */
    public function test_TC29_FUL_02_auto_close_menjadi_fulfilled_saat_target_kantong_tercapai(): void
    {
        $bloodRequest = $this->createBloodRequest([
            'request_code' => 'DC-REQ-FULL02',
            'bags_needed' => 2,
            'bags_fulfilled' => 1,
        ]);

        $unit1 = $this->createBloodUnit(['status' => BloodUnitStatus::DISPENSED->value]);
        $unit2 = $this->createBloodUnit(['status' => BloodUnitStatus::DISPENSED->value]);
        $xmt1 = $this->createCrossmatchTest($bloodRequest, $unit1);
        $xmt2 = $this->createCrossmatchTest($bloodRequest, $unit2);
        $this->createBastHandover($xmt1);
        $this->createBastHandover($xmt2);

        $this->actingAs($this->hospitalStaff)
            ->post(route('handovers.fulfillment.sweep'))
            ->assertRedirect(route('handovers.fulfillment.index'))
            ->assertSessionHas('success');

        $fresh = $bloodRequest->fresh();
        $this->assertSame(2, $fresh->bags_fulfilled);
        $this->assertSame(BloodRequestStatus::FULFILLED, $fresh->status);

        $this->actingAs($this->hospitalStaff)
            ->get(route('handovers.fulfillment.show', $bloodRequest))
            ->assertOk()
            ->assertSee($bloodRequest->request_code)
            ->assertSee('2 dari 2 Kantong')
            ->assertSee('(100%)');
    }
}

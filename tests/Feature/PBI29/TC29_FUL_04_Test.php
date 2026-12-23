<?php

namespace Tests\Feature\PBI29;

use App\Enums\BloodRequestStatus;
use Tests\Feature\Concerns\InteractsWithAnieTestData;
use Tests\TestCase;

class TC29_FUL_04_Test extends TestCase
{
    use InteractsWithAnieTestData;

    /**
     * TC29_FUL_04: Filter status, pencarian kode (q), dan pantauan linimasa oleh Pencari Darah pemilik kasus.
     */
    public function test_TC29_FUL_04_filter_pencarian_dan_pantauan_timeline_oleh_pencari_darah(): void
    {
        $seekerActive = $this->createBloodRequest([
            'request_code' => 'DC-REQ-SEEK01',
            'requester_id' => $this->seekerUser->id,
            'status' => BloodRequestStatus::ACTIVE->value,
        ]);

        $seekerFulfilled = $this->createBloodRequest([
            'request_code' => 'DC-REQ-SEEK02',
            'requester_id' => $this->seekerUser->id,
            'status' => BloodRequestStatus::FULFILLED->value,
            'bags_fulfilled' => 2,
        ]);

        $otherSeekerReq = $this->createBloodRequest([
            'request_code' => 'DC-REQ-OTHER9',
            'requester_id' => $this->otherSeekerUser->id,
            'status' => BloodRequestStatus::ACTIVE->value,
        ]);

        $this->actingAs($this->seekerUser)
            ->get(route('handovers.fulfillment.index', [
                'q' => 'DC-REQ-SEEK01',
                'status' => 'active',
            ]))
            ->assertOk()
            ->assertSee($seekerActive->request_code)
            ->assertDontSee($seekerFulfilled->request_code)
            ->assertDontSee($otherSeekerReq->request_code);

        $this->actingAs($this->seekerUser)
            ->get(route('handovers.fulfillment.show', $seekerActive))
            ->assertOk()
            ->assertSee($seekerActive->request_code)
            ->assertDontSee('Sinkronkan Status');

        $this->actingAs($this->seekerUser)
            ->get(route('handovers.fulfillment.show', $otherSeekerReq))
            ->assertForbidden();
    }
}

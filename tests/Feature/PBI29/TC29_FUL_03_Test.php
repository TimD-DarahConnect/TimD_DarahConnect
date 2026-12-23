<?php

namespace Tests\Feature\PBI29;

use App\Enums\BloodRequestStatus;
use Tests\Feature\Concerns\InteractsWithAnieTestData;
use Tests\TestCase;

class TC29_FUL_03_Test extends TestCase
{
    use InteractsWithAnieTestData;

    /**
     * TC29_FUL_03: Auto-close kasus kedaluwarsa saat expires_at lewat & blokir sync/sweep bagi non-staf (403).
     */
    public function test_TC29_FUL_03_auto_close_kedaluwarsa_dan_proteksi_sync_bagi_pemohon(): void
    {
        $overdueRequest = $this->createBloodRequest([
            'request_code' => 'DC-REQ-OVER01',
            'bags_needed' => 2,
            'bags_fulfilled' => 0,
            'expires_at' => now()->subHours(2),
        ]);

        $this->actingAs($this->seekerUser)
            ->post(route('handovers.fulfillment.sync', $overdueRequest))
            ->assertForbidden();

        $this->actingAs($this->seekerUser)
            ->post(route('handovers.fulfillment.sweep'))
            ->assertForbidden();

        $this->actingAs($this->hospitalStaff)
            ->post(route('handovers.fulfillment.sweep'))
            ->assertRedirect(route('handovers.fulfillment.index'))
            ->assertSessionHas('success');

        $this->assertSame(BloodRequestStatus::EXPIRED, $overdueRequest->fresh()->status);
    }
}

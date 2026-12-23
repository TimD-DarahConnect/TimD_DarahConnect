<?php

namespace Tests\Browser\PBI29;

use App\Enums\BloodRequestStatus;
use App\Models\BloodRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC29_FUL_01_Test extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    /**
     * TC29_FUL_01: Sinkronisasi pemenuhan parsial (1/2 kantong / 50%) tanpa menutup kasus.
     */
    public function test_TC29_FUL_01_sinkronisasi_pemenuhan_parsial_mempertahankan_status_active(): void
    {
        $bdrsStaff = User::where('email', 'bdrs.rshs@darahconnect.id')->firstOrFail();
        $bloodRequest = BloodRequest::where('request_code', 'DC-REQ-SEED02')->firstOrFail();
        $bloodRequest->update([
            'bags_needed' => 2,
            'bags_fulfilled' => 0,
            'status' => BloodRequestStatus::ACTIVE->value,
        ]);

        $this->browse(function (Browser $browser) use ($bdrsStaff, $bloodRequest) {
            $browser->loginAs($bdrsStaff)
                ->visit("/faskes/handovers/fulfillment/{$bloodRequest->id}")
                ->press('Sinkronkan Status Sekarang')
                ->waitForText('1 dari 2 Kantong')
                ->assertSee('(50%)')
                ->visit('/faskes/handovers/fulfillment')
                ->assertSee($bloodRequest->request_code)
                ->assertSee('1 / 2 kantong');
        });

        $this->assertSame(1, $bloodRequest->fresh()->bags_fulfilled);
        $this->assertSame(BloodRequestStatus::ACTIVE, $bloodRequest->fresh()->status);
    }
}

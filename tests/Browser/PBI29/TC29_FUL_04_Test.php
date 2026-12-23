<?php

namespace Tests\Browser\PBI29;

use App\Enums\BloodRequestStatus;
use App\Models\BloodRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC29_FUL_04_Test extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    /**
     * TC29_FUL_04: Filter status, pencarian kode (q), & pantauan linimasa pemenuhan oleh Pencari Darah pemilik kasus.
     */
    public function test_TC29_FUL_04_filter_pencarian_dan_pantauan_timeline_oleh_pencari_darah(): void
    {
        $seeker = User::where('email', 'pencari@darahconnect.id')->firstOrFail();
        $bloodRequest = BloodRequest::where('request_code', 'DC-REQ-SEED02')->firstOrFail();
        $bloodRequest->update([
            'requester_id' => $seeker->id,
            'status' => BloodRequestStatus::ACTIVE->value,
        ]);

        $this->browse(function (Browser $browser) use ($seeker, $bloodRequest) {
            $browser->loginAs($seeker)
                ->visit('/faskes/handovers/fulfillment')
                ->type('q', $bloodRequest->request_code)
                ->select('status', 'active')
                ->press('Filter')
                ->waitForText($bloodRequest->request_code)
                ->clickLink('Timeline')
                ->waitForText($bloodRequest->request_code)
                ->assertPathIs("/faskes/handovers/fulfillment/{$bloodRequest->id}")
                ->assertDontSee('Sinkronkan Status Sekarang');
        });
    }
}

<?php

namespace Tests\Browser\PBI29;

use App\Enums\BloodRequestStatus;
use App\Models\BastHandover;
use App\Models\BloodRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC29_FUL_03_Test extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    /**
     * TC29_FUL_03: Auto-close kasus kedaluwarsa saat expires_at lewat & pembatasan aksi sync bagi Pencari Darah.
     */
    public function test_TC29_FUL_03_auto_close_kedaluwarsa_dan_proteksi_sync_bagi_pemohon(): void
    {
        $bdrsStaff = User::where('email', 'bdrs.rshs@darahconnect.id')->firstOrFail();
        $seeker = User::where('email', 'pencari@darahconnect.id')->firstOrFail();
        $bloodRequest = BloodRequest::where('request_code', 'DC-REQ-SEED02')->firstOrFail();

        BastHandover::where('blood_request_id', $bloodRequest->id)->delete();
        $bloodRequest->update([
            'facility_id' => $bdrsStaff->facility_id,
            'bags_fulfilled' => 0,
            'status' => BloodRequestStatus::ACTIVE->value,
            'expires_at' => now()->subHours(2),
        ]);

        $this->browse(function (Browser $browser) use ($bdrsStaff, $seeker) {
            $status = $browser->loginAs($seeker)
                ->visit('/faskes/handovers/fulfillment')
                ->assertDontSee('Sinkronkan & Evaluasi Auto-Close')
                ->script("
                    const token = document.querySelector('meta[name=\"csrf-token\"]').content;
                    return fetch('/faskes/handovers/fulfillment/sweep', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }
                    }).then(r => r.status);
                ");

            $this->assertSame(403, $status[0] ?? null);

            $browser->loginAs($bdrsStaff)
                ->visit('/faskes/handovers/fulfillment')
                ->press('Sinkronkan & Evaluasi Auto-Close')
                ->waitForText('Evaluasi siklus selesai');
        });

        $this->assertSame(BloodRequestStatus::EXPIRED, $bloodRequest->fresh()->status);
    }
}

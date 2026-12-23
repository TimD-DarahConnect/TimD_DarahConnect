<?php

namespace Tests\Browser\PBI29;

use App\Enums\BastHandoverStatus;
use App\Enums\BloodRequestStatus;
use App\Enums\BloodUnitStatus;
use App\Models\BastHandover;
use App\Models\BloodRequest;
use App\Models\CrossmatchTest;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC29_FUL_02_Test extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    /**
     * TC29_FUL_02: Penutupan kasus otomatis (auto-close) menjadi fulfilled saat 2/2 kantong (100%) terpenuhi.
     */
    public function test_TC29_FUL_02_sweep_menutup_kasus_otomatis_menjadi_fulfilled(): void
    {
        $bdrsStaff = User::where('email', 'bdrs.rshs@darahconnect.id')->firstOrFail();
        $bloodRequest = BloodRequest::where('request_code', 'DC-REQ-SEED02')->firstOrFail();
        $bloodRequest->update([
            'facility_id' => $bdrsStaff->facility_id,
            'bags_needed' => 2,
            'bags_fulfilled' => 1,
            'status' => BloodRequestStatus::ACTIVE->value,
        ]);

        $secondCrossmatch = CrossmatchTest::where('crossmatch_code', 'DC-XMT-SEED01')->firstOrFail();
        $secondCrossmatch->bloodUnit->update(['status' => BloodUnitStatus::DISPENSED->value]);

        BastHandover::create([
            'crossmatch_test_id' => $secondCrossmatch->id,
            'blood_request_id' => $bloodRequest->id,
            'blood_unit_id' => $secondCrossmatch->blood_unit_id,
            'facility_id' => $secondCrossmatch->facility_id,
            'handed_over_by' => $bdrsStaff->id,
            'recipient_name' => 'Nadia Maharani',
            'recipient_relationship' => 'Keluarga Pasien',
            'handover_temperature_c' => 4.1,
            'bag_visual_ok' => true,
            'status' => BastHandoverStatus::SIGNED_COMPLETED->value,
            'recipient_signed_at' => now(),
        ]);

        $this->browse(function (Browser $browser) use ($bdrsStaff, $bloodRequest) {
            $browser->loginAs($bdrsStaff)
                ->visit('/faskes/handovers/fulfillment')
                ->press('Sinkronkan & Evaluasi Auto-Close')
                ->waitForText('Evaluasi siklus selesai')
                ->visit("/faskes/handovers/fulfillment/{$bloodRequest->id}")
                ->assertSee('2 dari 2 Kantong')
                ->assertSee('(100%)');
        });

        $this->assertSame(2, $bloodRequest->fresh()->bags_fulfilled);
        $this->assertSame(BloodRequestStatus::FULFILLED, $bloodRequest->fresh()->status);
    }
}

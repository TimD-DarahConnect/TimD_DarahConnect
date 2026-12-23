<?php

namespace Tests\Browser\PBI28;

use App\Enums\BastHandoverStatus;
use App\Enums\BloodUnitStatus;
use App\Models\BastHandover;
use App\Models\CrossmatchTest;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC28_BST_01_Test extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    /**
     * TC28_BST_01: Penerbitan BAST digital dari hasil crossmatch kompatibel, pengurangan stok atomik & unduh PDF QR.
     */
    public function test_TC28_BST_01_penerbitan_bast_digital_mendispense_kantong_dan_qr_pdf(): void
    {
        $bdrsStaff = User::where('email', 'bdrs.rshs@darahconnect.id')->firstOrFail();
        $readyCrossmatch = CrossmatchTest::where('crossmatch_code', 'DC-XMT-SEED01')->firstOrFail();

        $this->browse(function (Browser $browser) use ($bdrsStaff, $readyCrossmatch) {
            $browser->loginAs($bdrsStaff)
                ->visit("/faskes/handovers/bast/create?crossmatch_id={$readyCrossmatch->id}")
                ->waitFor('#crossmatch_test_id')
                ->select('crossmatch_test_id', (string) $readyCrossmatch->id)
                ->type('recipient_name', 'Nadia Maharani')
                ->select('recipient_relationship', 'Keluarga Pasien')
                ->type('handover_temperature_c', '4.2')
                ->check('#bag_visual_ok')
                ->press('Terbitkan BAST & Generate PDF')
                ->waitForText('Unduh BAST Resmi (PDF)')
                ->assertSee('BAST Digital')
                ->assertSee($readyCrossmatch->crossmatch_code);
        });

        $bast = BastHandover::where('crossmatch_test_id', $readyCrossmatch->id)->firstOrFail();
        $this->assertSame(BastHandoverStatus::ISSUED_AWAITING_SIGNATURE, $bast->status);
        $this->assertSame(BloodUnitStatus::DISPENSED, $readyCrossmatch->bloodUnit->fresh()->status);
    }
}

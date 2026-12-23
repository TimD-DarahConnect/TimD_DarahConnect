<?php

namespace Tests\Browser\PBI28;

use App\Enums\BastHandoverStatus;
use App\Models\CrossmatchTest;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\InteractsWithHandoverDuskData;
use Tests\DuskTestCase;

class TC28_BST_02_Test extends DuskTestCase
{
    use DatabaseTruncation;
    use InteractsWithHandoverDuskData;

    protected bool $seed = true;

    /**
     * TC28_BST_02: Konfirmasi tanda tangan digital BAST oleh pihak penerima / keluarga pasien.
     */
    public function test_TC28_BST_02_konfirmasi_tanda_tangan_digital_oleh_penerima(): void
    {
        $bdrsStaff = User::where('email', 'bdrs.rshs@darahconnect.id')->firstOrFail();
        $seeker = User::where('email', 'pencari@darahconnect.id')->firstOrFail();
        $readyCrossmatch = CrossmatchTest::where('crossmatch_code', 'DC-XMT-SEED01')->firstOrFail();
        $bast = $this->createAwaitingSignatureBast($readyCrossmatch, $bdrsStaff, $seeker->name);

        $this->browse(function (Browser $browser) use ($seeker, $bast) {
            $browser->loginAs($seeker)
                ->visit("/faskes/handovers/bast/{$bast->id}")
                ->waitFor('#confirm_receipt')
                ->check('#confirm_receipt')
                ->type('confirmation_notes', 'Diterima utuh dan dingin di ruang rawat.')
                ->press('Tanda Tangani & Sahkan BAST')
                ->waitForText('Tertandatangani')
                ->assertSee('Dokumen BAST kini berstatus Sah & Selesai');
        });

        $this->assertSame(BastHandoverStatus::SIGNED_COMPLETED, $bast->fresh()->status);
        $this->assertNotNull($bast->fresh()->recipient_signed_at);
    }
}

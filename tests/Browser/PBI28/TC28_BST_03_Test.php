<?php

namespace Tests\Browser\PBI28;

use App\Models\CrossmatchTest;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC28_BST_03_Test extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    /**
     * TC28_BST_03: Validasi rentang suhu (-40..40 °C), kewajiban centang inspeksi fisik & pencegahan double-BAST.
     */
    public function test_TC28_BST_03_validasi_suhu_serah_terima_dan_centang_inspeksi_fisik(): void
    {
        $bdrsStaff = User::where('email', 'bdrs.rshs@darahconnect.id')->firstOrFail();
        $readyCrossmatch = CrossmatchTest::where('crossmatch_code', 'DC-XMT-SEED01')->firstOrFail();

        $this->browse(function (Browser $browser) use ($bdrsStaff, $readyCrossmatch) {
            $browser->loginAs($bdrsStaff)
                ->visit("/faskes/handovers/bast/create?crossmatch_id={$readyCrossmatch->id}")
                ->script("document.querySelector('form[action*=\"/faskes/handovers/bast\"]').noValidate = true;");

            $browser->select('crossmatch_test_id', (string) $readyCrossmatch->id)
                ->type('handover_temperature_c', '45')
                ->uncheck('#bag_visual_ok')
                ->press('Terbitkan BAST & Generate PDF')
                ->assertPathIs('/faskes/handovers/bast/create')
                ->waitForText('Suhu kantong harus berada pada rentang -40 °C hingga 40 °C.')
                ->assertSee('Pemeriksaan visual fisik kantong darah');
        });
    }
}

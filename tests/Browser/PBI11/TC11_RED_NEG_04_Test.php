<?php

namespace Tests\Browser\PBI11;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC11_RED_NEG_04_Test extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    public function test_TC11_RED_NEG_04(): void
    {
        $donor = User::where('email', 'pendonor@darahconnect.id')->firstOrFail();

        $this->browse(function (Browser $browser) use ($donor) {
            $browser->loginAs($donor)
                ->visit('/donor/discovery?tab=best_match&q=KASUS_TIDAK_KOMPATIBEL_99999')
                ->assertSee('Belum Ada Permohonan Darurat yang Kompatibel')
                ->assertSee('Reset Filter Rekomendasi')
                ->screenshot('TC11_RED_NEG_04');
        });
    }
}

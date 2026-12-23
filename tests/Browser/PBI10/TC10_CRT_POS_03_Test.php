<?php

namespace Tests\Browser\PBI10;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC10_CRT_POS_03_Test extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    public function test_TC10_CRT_POS_03(): void
    {
        $donor = User::where('email', 'pendonor@darahconnect.id')->firstOrFail();

        $this->browse(function (Browser $browser) use ($donor) {
            $browser->loginAs($donor)
                ->visit('/donor/discovery?blood_type=O&rhesus=%2B')
                ->assertSee('Filter Cepat Profil Anda:')
                ->assertSee('Kompatibel Darah Saya')
                ->assertQueryStringHas('blood_type', 'O')
                ->assertQueryStringHas('rhesus', '+')
                ->screenshot('TC10_CRT_POS_03');
        });
    }
}

<?php

namespace Tests\Browser\PBI11;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC11_RED_POS_01_Test extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    public function test_TC11_RED_POS_01(): void
    {
        $donor = User::where('email', 'pendonor@darahconnect.id')->firstOrFail();

        $this->browse(function (Browser $browser) use ($donor) {
            $browser->loginAs($donor)
                ->visit('/donor/discovery?tab=best_match')
                ->assertSee('Rekomendasi Cerdas (Best Match)')
                ->assertSee('Profil Aktif: Golongan')
                ->screenshot('TC11_RED_POS_01');
        });
    }
}

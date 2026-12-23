<?php

namespace Tests\Browser\PBI10;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC10_DEL_POS_01_Test extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    public function test_TC10_DEL_POS_01(): void
    {
        $donor = User::where('email', 'pendonor@darahconnect.id')->firstOrFail();

        $this->browse(function (Browser $browser) use ($donor) {
            $browser->loginAs($donor)
                ->visit('/donor/discovery?blood_type=O&rhesus=%2B')
                ->assertSee('Reset Semua Filter')
                ->visit('/donor/discovery')
                ->assertPathIs('/donor/discovery')
                ->assertQueryStringMissing('blood_type')
                ->screenshot('TC10_DEL_POS_01');
        });
    }
}

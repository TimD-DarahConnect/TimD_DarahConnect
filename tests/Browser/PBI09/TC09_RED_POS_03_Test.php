<?php

namespace Tests\Browser\PBI09;

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC09_RED_POS_03_Test extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    public function test_TC09_RED_POS_03(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/donor/discovery?lat=-6.9025&lng=107.6186')
                ->assertPresent('#useGpsBtn')
                ->assertSee('Titik GPS Perangkat Saat Ini')
                ->assertSee('Reset Titik Acuan')
                ->screenshot('TC09_RED_POS_03');
        });
    }
}

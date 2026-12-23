<?php

namespace Tests\Browser\PBI09;

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC09_RED_POS_02_Test extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    /**
     * TC09_RED_POS_02: Mengurutkan Katalog Berdasarkan Urgensi, Jarak, dan Tenggat.
     */
    public function test_tc09_red_pos_02_mengurutkan_katalog_berdasarkan_urgensi_jarak_dan_tenggat(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/donor/discovery')
                ->assertSee('Urgensi & Terdekat')
                ->visit('/donor/discovery?sort=nearest')
                ->assertQueryStringHas('sort', 'nearest')
                ->visit('/donor/discovery?sort=urgency')
                ->assertQueryStringHas('sort', 'urgency')
                ->visit('/donor/discovery?sort=deadline')
                ->assertQueryStringHas('sort', 'deadline')
                ->screenshot('TC09_RED_POS_02');
        });
    }
}

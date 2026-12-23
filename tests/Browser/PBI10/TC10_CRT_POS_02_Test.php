<?php

namespace Tests\Browser\PBI10;

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC10_CRT_POS_02_Test extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    public function test_TC10_CRT_POS_02(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/donor/discovery')
                ->script("document.querySelectorAll('.js-auto-filter').forEach(el => el.replaceWith(el.cloneNode(true)));");

            $browser->select('blood_type', 'O')
                ->select('rhesus', '+')
                ->select('component', 'PRC')
                ->type('q', 'RS')
                ->press('Terapkan Filter')
                ->assertQueryStringHas('blood_type', 'O')
                ->assertQueryStringHas('rhesus', '+')
                ->assertQueryStringHas('component', 'PRC')
                ->assertQueryStringHas('q', 'RS')
                ->screenshot('TC10_CRT_POS_02');
        });
    }
}

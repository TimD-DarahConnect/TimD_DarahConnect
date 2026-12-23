<?php

namespace Tests\Browser\PBI10;

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC10_UPD_POS_01_Test extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    public function test_TC10_UPD_POS_01(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/donor/discovery?blood_type=O')
                ->script("document.querySelectorAll('.js-auto-filter').forEach(el => el.replaceWith(el.cloneNode(true)));");

            $browser->select('blood_type', 'A')
                ->select('rhesus', '-')
                ->press('Terapkan Filter')
                ->assertQueryStringHas('blood_type', 'A')
                ->assertQueryStringHas('rhesus', '-')
                ->screenshot('TC10_UPD_POS_01');
        });
    }
}

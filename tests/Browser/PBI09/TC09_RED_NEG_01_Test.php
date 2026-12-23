<?php

namespace Tests\Browser\PBI09;

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC09_RED_NEG_01_Test extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    public function test_TC09_RED_NEG_01(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/donor/discovery/999999')
                ->assertSee('404')
                ->screenshot('TC09_RED_NEG_01');
        });
    }
}

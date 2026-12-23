<?php

namespace Tests\Browser\PBI10;

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC10_DEL_NEG_01_Test extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    public function test_TC10_DEL_NEG_01(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/donor/discovery')
                ->assertDontSee('Reset Semua Filter')
                ->screenshot('TC10_DEL_NEG_01');
        });
    }
}

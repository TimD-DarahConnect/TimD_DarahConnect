<?php

namespace Tests\Browser\PBI10;

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC10_CRT_POS_01_Test extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    public function test_TC10_CRT_POS_01(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/donor/discovery')
                ->script("document.querySelectorAll('.js-auto-filter').forEach(el => el.replaceWith(el.cloneNode(true)));");

            $browser->select('blood_type', 'O')
                ->press('Terapkan Filter')
                ->assertQueryStringHas('blood_type', 'O')
                ->assertSee('Matriks Kompatibilitas Transfusi Aktif')
                ->screenshot('TC10_CRT_POS_01');
        });
    }
}

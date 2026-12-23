<?php

namespace Tests\Browser\PBI10;

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC10_CRT_NEG_01_Test extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    public function test_TC10_CRT_NEG_01(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/donor/discovery')
                ->script("document.querySelectorAll('.js-auto-filter').forEach(el => el.replaceWith(el.cloneNode(true)));");

            $browser->select('blood_type', 'AB')
                ->select('rhesus', '-')
                ->type('q', 'KATA_KUNCI_KOSONG_99999')
                ->press('Terapkan Filter')
                ->assertSee('Tidak Ada Permohonan Aktif yang Cocok')
                ->screenshot('TC10_CRT_NEG_01');
        });
    }
}

<?php

namespace Tests\Browser\PBI10;

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC10_UPD_NEG_01_Test extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    public function test_TC10_UPD_NEG_01(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/donor/discovery?blood_type=X&component=SALAH')
                ->assertSee('Kebutuhan Darah Aktif Terverifikasi')
                ->screenshot('TC10_UPD_NEG_01');
        });
    }
}

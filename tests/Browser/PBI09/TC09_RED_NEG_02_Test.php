<?php

namespace Tests\Browser\PBI09;

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC09_RED_NEG_02_Test extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    public function test_TC09_RED_NEG_02(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/donor/discovery?sort=salah&lat=-95&lng=200')
                ->assertSee('Kebutuhan Darah Aktif Terverifikasi')
                ->assertDontSee('Titik GPS Perangkat Saat Ini')
                ->screenshot('TC09_RED_NEG_02');
        });
    }
}

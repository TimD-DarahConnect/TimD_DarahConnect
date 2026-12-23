<?php

namespace Tests\Browser\PBI11;

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC11_RED_NEG_01_Test extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    public function test_TC11_RED_NEG_01(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->visit('/donor/discovery?tab=best_match')
                ->assertSee('Masuk untuk Mengaktifkan Rekomendasi Cerdas')
                ->assertSee('Masuk sebagai Pendonor')
                ->screenshot('TC11_RED_NEG_01');
        });
    }
}

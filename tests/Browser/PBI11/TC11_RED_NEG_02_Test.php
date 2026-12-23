<?php

namespace Tests\Browser\PBI11;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC11_RED_NEG_02_Test extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    public function test_TC11_RED_NEG_02(): void
    {
        $seeker = User::where('email', 'pencari@darahconnect.id')->first()
            ?? User::where('role', UserRole::PENCARI_DARAH->value)->firstOrFail();

        $this->browse(function (Browser $browser) use ($seeker) {
            $browser->loginAs($seeker)
                ->visit('/donor/discovery?tab=best_match')
                ->assertSee('Khusus Profil Relawan Pendonor')
                ->assertSee('Buka Semua Permohonan Aktif')
                ->screenshot('TC11_RED_NEG_02');
        });
    }
}

<?php

namespace Tests\Browser\PBI11;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Carbon;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC11_RED_POS_02_Test extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    public function test_TC11_RED_POS_02(): void
    {
        $donor = User::where('email', 'pendonor@darahconnect.id')->firstOrFail();
        $originalLastDonated = $donor->last_donated_at;

        $donor->update(['last_donated_at' => Carbon::today()->subDays(25)]);

        try {
            $this->browse(function (Browser $browser) use ($donor) {
                $browser->loginAs($donor)
                    ->visit('/donor/discovery?tab=best_match')
                    ->assertSee('Catatan medis: riwayat donor terakhir Anda tercatat')
                    ->screenshot('TC11_RED_POS_02');
            });
        } finally {
            $donor->update(['last_donated_at' => $originalLastDonated]);
        }
    }
}

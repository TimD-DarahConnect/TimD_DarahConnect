<?php

namespace Tests\Browser\PBI11;

use App\Enums\BloodType;
use App\Enums\Rhesus;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC11_RED_NEG_03_Test extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    public function test_TC11_RED_NEG_03(): void
    {
        $donor = User::where('email', 'pendonor@darahconnect.id')->firstOrFail();
        $originalBloodType = $donor->blood_type?->value ?? BloodType::O->value;
        $originalRhesus = $donor->rhesus?->value ?? Rhesus::POSITIVE->value;

        $donor->update(['blood_type' => null, 'rhesus' => null]);

        try {
            $this->browse(function (Browser $browser) use ($donor) {
                $browser->loginAs($donor)
                    ->visit('/donor/discovery?tab=best_match')
                    ->assertSee('Profil Golongan Darah Belum Lengkap')
                    ->assertSee('Gunakan Filter Kompatibilitas Manual')
                    ->screenshot('TC11_RED_NEG_03');
            });
        } finally {
            $donor->update([
                'blood_type' => $originalBloodType,
                'rhesus' => $originalRhesus,
            ]);
        }
    }
}

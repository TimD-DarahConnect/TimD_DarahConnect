<?php

namespace Tests\Browser\PBI09;

use App\Models\BloodRequest;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC09_RED_POS_01_Test extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    public function test_TC09_RED_POS_01(): void
    {
        $activeRequest = BloodRequest::query()
            ->active()
            ->whereColumn('bags_fulfilled', '<', 'bags_needed')
            ->first();

        $this->browse(function (Browser $browser) use ($activeRequest) {
            $browser->visit('/donor/discovery')
                ->assertPathIs('/donor/discovery')
                ->assertSee('Kebutuhan Darah Aktif Terverifikasi')
                ->assertPresent('#discoveryMap');

            if ($activeRequest !== null) {
                $browser->visit('/donor/discovery/'.$activeRequest->id)
                    ->assertSee('Progres Pemenuhan Kebutuhan Darah')
                    ->assertSee('Kesiapan Donor Darurat');
            }

            $browser->screenshot('TC09_RED_POS_01');
        });
    }
}

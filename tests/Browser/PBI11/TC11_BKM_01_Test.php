<?php

namespace Tests\Browser\PBI11;

use App\Models\BloodRequest;
use App\Models\BloodRequestBookmark;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC11_BKM_01_Test extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    /**
     * TC11_BKM_01: Pendonor menyimpan permohonan darah aktif dari /donor/discovery & membuka /donor/discovery/bookmarks.
     */
    public function test_TC11_BKM_01_pendonor_menyimpan_permohonan_dan_membuka_daftar_tersimpan(): void
    {
        $donor = User::where('email', 'pendonor@darahconnect.id')->firstOrFail();
        $activeRequest = BloodRequest::where('request_code', 'DC-REQ-SEED02')->firstOrFail();

        BloodRequestBookmark::where('user_id', $donor->id)->delete();

        $formSelector = "form[action$='/{$activeRequest->id}/bookmark']";

        $this->browse(function (Browser $browser) use ($donor, $activeRequest, $formSelector) {
            $browser->loginAs($donor)
                ->visit('/donor/discovery')
                ->waitFor($formSelector)
                ->click("{$formSelector} .js-bookmark-btn")
                ->waitForTextIn($formSelector, 'Tersimpan')
                ->assertSeeIn('#watchlistCountBadge', '1')
                ->clickLink('Permohonan Tersimpan')
                ->waitForText('Permohonan Darurat Tersimpan')
                ->assertPathIs('/donor/discovery/bookmarks')
                ->assertSee($activeRequest->request_code)
                ->assertSee('Salin Tautan');
        });

        $this->assertDatabaseHas('blood_request_bookmarks', [
            'user_id' => $donor->id,
            'blood_request_id' => $activeRequest->id,
        ]);
    }
}

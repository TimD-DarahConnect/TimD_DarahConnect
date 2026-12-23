<?php

namespace Tests\Browser\PBI11;

use App\Enums\BloodRequestStatus;
use App\Models\BloodRequest;
use App\Models\BloodRequestBookmark;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC11_BKM_02_Test extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    /**
     * TC11_BKM_02: Penghapusan bookmark, proteksi peran non-pendonor (403), dan penolakan kasus non-aktif.
     */
    public function test_TC11_BKM_02_unbookmark_proteksi_non_pendonor_dan_penolakan_kasus_non_aktif(): void
    {
        $donor = User::where('email', 'pendonor@darahconnect.id')->firstOrFail();
        $bdrsStaff = User::where('email', 'bdrs.rshs@darahconnect.id')->firstOrFail();
        $activeRequest = BloodRequest::where('request_code', 'DC-REQ-SEED02')->firstOrFail();

        BloodRequestBookmark::updateOrCreate([
            'user_id' => $donor->id,
            'blood_request_id' => $activeRequest->id,
        ]);

        $this->browse(function (Browser $browser) use ($donor, $bdrsStaff, $activeRequest) {
            $browser->loginAs($bdrsStaff)
                ->visit('/donor/discovery/bookmarks')
                ->assertSee('403');

            $browser->loginAs($donor)
                ->visit('/donor/discovery/bookmarks')
                ->waitForText($activeRequest->request_code)
                ->within("form[action$='/{$activeRequest->id}/bookmark']", function (Browser $form) {
                    $form->press('Hapus');
                })
                ->waitForText('Belum Ada Permohonan yang Disimpan');
        });

        $this->assertDatabaseMissing('blood_request_bookmarks', [
            'user_id' => $donor->id,
            'blood_request_id' => $activeRequest->id,
        ]);

        $activeRequest->update(['status' => BloodRequestStatus::FULFILLED->value]);

        $this->browse(function (Browser $browser) use ($donor, $activeRequest) {
            $status = $browser->loginAs($donor)
                ->visit('/donor/discovery')
                ->script("
                    const token = document.querySelector('meta[name=\"csrf-token\"]').content;
                    return fetch('/donor/discovery/{$activeRequest->id}/bookmark', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }
                    }).then(r => r.status);
                ");

            $this->assertSame(422, $status[0] ?? null);
        });
    }
}

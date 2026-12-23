<?php

namespace Tests\Browser\PBI27;

use App\Enums\BloodUnitStatus;
use App\Models\BloodRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\InteractsWithHandoverDuskData;
use Tests\DuskTestCase;

class TC27_XMT_03_Test extends DuskTestCase
{
    use DatabaseTruncation;
    use InteractsWithHandoverDuskData;

    protected bool $seed = true;

    /**
     * TC27_XMT_03: Proteksi peran non-faskes (403) dan penolakan kantong yang sudah tidak tersedia.
     */
    public function test_TC27_XMT_03_proteksi_non_faskes_dan_penolakan_kantong_tidak_tersedia(): void
    {
        $donor = User::where('email', 'pendonor@darahconnect.id')->firstOrFail();
        $bdrsStaff = User::where('email', 'bdrs.rshs@darahconnect.id')->firstOrFail();
        $activeRequest = BloodRequest::where('request_code', 'DC-REQ-SEED02')->firstOrFail();
        $unit = $this->createAvailableDuskUnit($bdrsStaff, 'DC-BAG-DUSK03', 'BDRS-PRC-03');

        $this->browse(function (Browser $browser) use ($donor, $bdrsStaff, $activeRequest, $unit) {
            $browser->loginAs($donor)
                ->visit('/faskes/handovers/crossmatches')
                ->assertSee('403');

            $browser->loginAs($bdrsStaff)
                ->visit('/faskes/handovers/crossmatches/create')
                ->select('blood_request_id', (string) $activeRequest->id)
                ->select('blood_unit_id', (string) $unit->id)
                ->type('patient_sample_code', 'EDTA-DUSK-03');

            $unit->update(['status' => BloodUnitStatus::RESERVED->value]);

            $browser->press('Simpan Hasil Crossmatch')
                ->waitForText('sudah tidak berstatus tersedia')
                ->assertPathIs('/faskes/handovers/crossmatches/create');
        });
    }
}

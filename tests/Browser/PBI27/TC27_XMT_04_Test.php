<?php

namespace Tests\Browser\PBI27;

use App\Models\BloodRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\InteractsWithHandoverDuskData;
use Tests\DuskTestCase;

class TC27_XMT_04_Test extends DuskTestCase
{
    use DatabaseTruncation;
    use InteractsWithHandoverDuskData;

    protected bool $seed = true;

    /**
     * TC27_XMT_04: Validasi batas panjang kode sampel (< 4 karakter) dan kelengkapan parameter wajib.
     */
    public function test_TC27_XMT_04_validasi_batas_kode_sampel_dan_parameter_wajib(): void
    {
        $bdrsStaff = User::where('email', 'bdrs.rshs@darahconnect.id')->firstOrFail();
        $activeRequest = BloodRequest::where('request_code', 'DC-REQ-SEED02')->firstOrFail();
        $availableUnit = $this->createAvailableDuskUnit($bdrsStaff, 'DC-BAG-DUSK04', 'BDRS-PRC-04');

        $this->browse(function (Browser $browser) use ($bdrsStaff, $activeRequest, $availableUnit) {
            $browser->loginAs($bdrsStaff)
                ->visit('/faskes/handovers/crossmatches/create')
                ->script("document.querySelector('form[action*=\"/faskes/handovers/crossmatches\"]').noValidate = true;");

            $browser->select('blood_request_id', (string) $activeRequest->id)
                ->select('blood_unit_id', (string) $availableUnit->id)
                ->type('patient_sample_code', 'AB')
                ->press('Simpan Hasil Crossmatch')
                ->assertPathIs('/faskes/handovers/crossmatches/create')
                ->assertPresent('.invalid-feedback');
        });
    }
}

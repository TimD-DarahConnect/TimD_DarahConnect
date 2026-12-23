<?php

namespace Tests\Browser\PBI27;

use App\Enums\BloodUnitStatus;
use App\Enums\CrossmatchResult;
use App\Models\BloodRequest;
use App\Models\CrossmatchTest;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\InteractsWithHandoverDuskData;
use Tests\DuskTestCase;

class TC27_XMT_01_Test extends DuskTestCase
{
    use DatabaseTruncation;
    use InteractsWithHandoverDuskData;

    protected bool $seed = true;

    /**
     * TC27_XMT_01: Pencatatan uji crossmatch kompatibel (4 fase Negatif) & reservasi kantong otomatis.
     */
    public function test_TC27_XMT_01_crossmatch_kompatibel_menyimpan_hasil_dan_mereservasi_kantong(): void
    {
        $bdrsStaff = User::where('email', 'bdrs.rshs@darahconnect.id')->firstOrFail();
        $activeRequest = BloodRequest::where('request_code', 'DC-REQ-SEED02')->firstOrFail();
        $availableUnit = $this->createAvailableDuskUnit($bdrsStaff, 'DC-BAG-DUSK01', 'BDRS-PRC-01');

        $this->browse(function (Browser $browser) use ($bdrsStaff, $activeRequest, $availableUnit) {
            $browser->loginAs($bdrsStaff)
                ->visit('/faskes/handovers/crossmatches/create')
                ->select('blood_request_id', (string) $activeRequest->id)
                ->select('blood_unit_id', (string) $availableUnit->id)
                ->type('patient_sample_code', 'EDTA-DUSK-01')
                ->select('test_method', CrossmatchTest::METHOD_GEL_CARD)
                ->select('major_phase', 'negative')
                ->select('minor_phase', 'negative')
                ->select('auto_control', 'negative')
                ->select('direct_coombs', 'negative')
                ->press('Simpan Hasil Crossmatch')
                ->waitForText('Laporan Hasil Uji Silang Serasi')
                ->assertSee('Kompatibel')
                ->assertSee('Terbitkan BAST Digital')
                ->visit('/faskes/handovers/crossmatches')
                ->assertSee($availableUnit->bag_barcode)
                ->assertSee('Terbitkan BAST');
        });

        $crossmatch = CrossmatchTest::where('blood_unit_id', $availableUnit->id)->firstOrFail();
        $this->assertSame(CrossmatchResult::COMPATIBLE, $crossmatch->result);
        $this->assertSame(BloodUnitStatus::RESERVED, $availableUnit->fresh()->status);
    }
}

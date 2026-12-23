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

class TC27_XMT_02_Test extends DuskTestCase
{
    use DatabaseTruncation;
    use InteractsWithHandoverDuskData;

    protected bool $seed = true;

    /**
     * TC27_XMT_02: Penahanan otomatis saat Fase Mayor Positif 2+ dan kantong tetap berstatus available.
     */
    public function test_TC27_XMT_02_fase_mayor_positif_menandai_inkompatibel_dan_kantong_tetap_available(): void
    {
        $bdrsStaff = User::where('email', 'bdrs.rshs@darahconnect.id')->firstOrFail();
        $activeRequest = BloodRequest::where('request_code', 'DC-REQ-SEED02')->firstOrFail();
        $availableUnit = $this->createAvailableDuskUnit($bdrsStaff, 'DC-BAG-DUSK02', 'BDRS-PRC-02');

        $this->browse(function (Browser $browser) use ($bdrsStaff, $activeRequest, $availableUnit) {
            $browser->loginAs($bdrsStaff)
                ->visit('/faskes/handovers/crossmatches/create')
                ->select('blood_request_id', (string) $activeRequest->id)
                ->select('blood_unit_id', (string) $availableUnit->id)
                ->type('patient_sample_code', 'EDTA-DUSK-02')
                ->select('major_phase', '2+')
                ->press('Simpan Hasil Crossmatch')
                ->waitForText('Laporan Hasil Uji Silang Serasi')
                ->assertSee('Inkompatibel (Ditolak Medis)')
                ->assertDontSee('Terbitkan BAST Digital');
        });

        $crossmatch = CrossmatchTest::where('blood_unit_id', $availableUnit->id)->firstOrFail();
        $this->assertSame(CrossmatchResult::INCOMPATIBLE, $crossmatch->result);
        $this->assertSame(BloodUnitStatus::AVAILABLE, $availableUnit->fresh()->status);
    }
}

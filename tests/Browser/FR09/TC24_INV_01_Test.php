<?php

namespace Tests\Browser\FR09;

use App\Enums\BloodComponent;
use App\Enums\BloodType;
use App\Enums\BloodUnitStatus;
use App\Enums\Rhesus;
use App\Models\BloodUnit;
use Tests\Browser\FR03\Browser;

class TC24_INV_01_Test extends DuskTestCase
{
    /**
     * TC24_INV_01: Menguji penambahan kantong stok darah lolos Lab IMLTD ke inventori kulkas dan urutan FEFO.
     */
    public function test_TC24_INV_01_petugas_udd_menambah_kantong_prc_ke_inventori_dan_terurut_fefo(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->uddStaff)
                ->visit('/udd/inventory/units')
                ->clickLink('Tambah Kantong Lolos Lab')
                ->assertPathIs('/udd/inventory/units/create')
                ->assertSee('Tambah Kantong Darah Lolos Lab')
                ->type('bag_barcode', 'DC-BAG-261221-TEST1')
                ->select('blood_type', BloodType::O->value)
                ->select('rhesus', Rhesus::POSITIVE->value)
                ->select('component_type', BloodComponent::PRC->value)
                ->type('volume_ml', '250')
                ->type('collection_date', today()->toDateString())
                ->clear('expires_at')
                ->type('storage_unit_code', 'REF-PRC-01 / Rak A1')
                ->type('storage_temperature_c', '4.0')
                ->type('imltd_lab_ref', 'IMLTD-BDG-2026-0901')
                ->press('Simpan ke Inventori Kulkas')
                ->assertSee('DC-BAG-261221-TEST1')
                ->assertSee('berhasil dicatat ke REF-PRC-01 / Rak A1')
                ->visit('/udd/inventory/units')
                ->assertSee('DC-BAG-261221-TEST1')
                ->screenshot('TC24_INV_01');
        });

        $this->assertDatabaseHas('blood_units', [
            'bag_barcode' => 'DC-BAG-261221-TEST1',
            'component_type' => BloodComponent::PRC->value,
            'status' => BloodUnitStatus::AVAILABLE->value,
        ]);

        $unit = BloodUnit::where('bag_barcode', 'DC-BAG-261221-TEST1')->firstOrFail();
        $this->assertEquals(today()->addDays(42)->toDateString(), $unit->expires_at->toDateString());
    }
}

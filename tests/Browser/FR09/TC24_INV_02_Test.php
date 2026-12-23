<?php

namespace Tests\Browser\FR09;

use App\Enums\BloodComponent;
use App\Enums\BloodType;
use App\Enums\Rhesus;
use Tests\Browser\FR03\Browser;

class TC24_INV_02_Test extends DuskTestCase
{
    /**
     * TC24_INV_02: Menguji validasi keunikan nomor barcode kantong darah saat penambahan stok.
     */
    public function test_TC24_INV_02_menolak_duplikasi_nomor_barcode_kantong_darah(): void
    {
        $this->createBloodUnit([
            'bag_barcode' => 'DC-BAG-SEED01',
        ]);

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->uddStaff)
                ->visit('/udd/inventory/units/create')
                ->type('bag_barcode', 'DC-BAG-SEED01')
                ->select('blood_type', BloodType::O->value)
                ->select('rhesus', Rhesus::POSITIVE->value)
                ->select('component_type', BloodComponent::PRC->value)
                ->type('volume_ml', '250')
                ->type('collection_date', today()->toDateString())
                ->type('storage_unit_code', 'REF-PRC-01 / Rak A1')
                ->type('storage_temperature_c', '4.0')
                ->type('imltd_lab_ref', 'IMLTD-BDG-2026-0902')
                ->press('Simpan ke Inventori Kulkas')
                ->assertPathIs('/udd/inventory/units/create')
                ->assertSee('Nomor barcode kantong darah ini sudah terdaftar dalam inventori.')
                ->screenshot('TC24_INV_02');
        });
    }
}

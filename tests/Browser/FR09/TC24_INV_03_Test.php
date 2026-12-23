<?php

namespace Tests\Browser\FR09;

use App\Enums\BloodComponent;
use App\Enums\BloodType;
use App\Enums\Rhesus;
use Tests\Browser\FR03\Browser;

class TC24_INV_03_Test extends DuskTestCase
{
    /**
     * TC24_INV_03: Menguji validasi batas suhu rantai dingin, batas maksimal masa simpan, dan panjang minimal barcode.
     */
    public function test_TC24_INV_03_menolak_batas_suhu_masa_simpan_dan_barcode_tidak_valid(): void
    {
        $this->browse(function (Browser $browser) {
            // Step 1: barcode 5 karakter (Min - 1), suhu 1.9 C (Min - 0.1), expires_at +43 hari (Max + 1)
            $browser->loginAs($this->uddStaff)
                ->visit('/udd/inventory/units/create')
                ->type('bag_barcode', 'BAG01')
                ->select('blood_type', BloodType::B->value)
                ->select('rhesus', Rhesus::POSITIVE->value)
                ->select('component_type', BloodComponent::PRC->value)
                ->type('volume_ml', '250')
                ->type('collection_date', today()->toDateString())
                ->type('expires_at', today()->addDays(43)->toDateString())
                ->type('storage_unit_code', 'REF-PRC-01')
                ->type('storage_temperature_c', '1.9')
                ->type('imltd_lab_ref', 'IMLTD-BDG-2026-0903')
                ->press('Simpan ke Inventori Kulkas')
                ->assertPathIs('/udd/inventory/units/create');

            // Step 2: barcode valid, expires_at +42 hari (Max), suhu 6.1 C (Max + 0.1)
            $browser->visit('/udd/inventory/units/create')
                ->type('bag_barcode', 'DC-BAG-261221-MAX01')
                ->select('blood_type', BloodType::B->value)
                ->select('rhesus', Rhesus::POSITIVE->value)
                ->select('component_type', BloodComponent::PRC->value)
                ->type('volume_ml', '250')
                ->type('collection_date', today()->toDateString())
                ->type('expires_at', today()->addDays(42)->toDateString())
                ->type('storage_unit_code', 'REF-PRC-01')
                ->type('storage_temperature_c', '6.1')
                ->type('imltd_lab_ref', 'IMLTD-BDG-2026-0903')
                ->press('Simpan ke Inventori Kulkas')
                ->assertPathIs('/udd/inventory/units/create')
                ->assertSee('melanggar standar rantai dingin komponen PRC')
                ->screenshot('TC24_INV_03');
        });
    }
}

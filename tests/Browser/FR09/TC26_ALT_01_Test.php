<?php

namespace Tests\Browser\FR09;

use App\Enums\BloodComponent;
use App\Enums\BloodType;
use App\Enums\Rhesus;
use Tests\Browser\FR03\Browser;

class TC26_ALT_01_Test extends DuskTestCase
{
    /**
     * TC26_ALT_01: Menguji indikator peringatan stok kritis (minimum stock alert) pada matriks 8x4 saat stok di bawah batas aman.
     */
    public function test_TC26_ALT_01_menampilkan_indikator_stok_kritis_pada_matriks_8x4(): void
    {
        $this->createBloodUnit([
            'bag_barcode' => 'DC-BAG-ALT001',
            'blood_type' => BloodType::O->value,
            'rhesus' => Rhesus::POSITIVE->value,
            'component_type' => BloodComponent::PRC->value,
        ]);
        $this->createBloodUnit([
            'bag_barcode' => 'DC-BAG-ALT002',
            'blood_type' => BloodType::O->value,
            'rhesus' => Rhesus::POSITIVE->value,
            'component_type' => BloodComponent::PRC->value,
        ]);

        $this->createInventoryThreshold(BloodType::O, Rhesus::POSITIVE, BloodComponent::PRC, 4, 6);

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->uddStaff)
                ->visit('/udd/inventory/alerts')
                ->assertPathIs('/udd/inventory/alerts')
                ->assertSee('Peringatan Stok Kritis')
                ->assertSee('O+')
                ->assertSee('PRC')
                ->screenshot('TC26_ALT_01');
        });
    }
}

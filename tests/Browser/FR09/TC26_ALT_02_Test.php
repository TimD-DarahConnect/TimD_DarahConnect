<?php

namespace Tests\Browser\FR09;

use App\Enums\BloodComponent;
use App\Enums\BloodType;
use App\Enums\Rhesus;
use Tests\Browser\FR03\Browser;

class TC26_ALT_02_Test extends DuskTestCase
{
    /**
     * TC26_ALT_02: Menguji evaluasi status Waspada dan status Aman lewat konfigurasi ambang batas.
     */
    public function test_TC26_ALT_02_evaluasi_status_waspada_dan_aman_melalui_ambang_batas(): void
    {
        $this->createBloodUnit(['bag_barcode' => 'DC-BAG-BND001']);
        $this->createBloodUnit(['bag_barcode' => 'DC-BAG-BND002']);
        $this->createInventoryThreshold(BloodType::O, Rhesus::POSITIVE, BloodComponent::PRC, 4, 6);

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->uddStaff)
                ->visit('/udd/inventory/alerts')
                ->select('blood_type', BloodType::O->value)
                ->select('rhesus', Rhesus::POSITIVE->value)
                ->select('component_type', BloodComponent::PRC->value)
                ->type('minimum_safe_bags', '2')
                ->type('warning_buffer_bags', '2')
                ->press('Simpan Ambang Batas Harian')
                ->assertPathIs('/udd/inventory/alerts')
                ->assertSee('Ambang batas aman stok O+ (PRC) diperbarui: Kritis < 2 kantong, Waspada')
                ->select('blood_type', BloodType::O->value)
                ->select('rhesus', Rhesus::POSITIVE->value)
                ->select('component_type', BloodComponent::PRC->value)
                ->type('minimum_safe_bags', '1')
                ->type('warning_buffer_bags', '1')
                ->press('Simpan Ambang Batas Harian')
                ->assertPathIs('/udd/inventory/alerts')
                ->assertSee('Ambang batas aman stok O+ (PRC) diperbarui: Kritis < 1 kantong, Waspada')
                ->screenshot('TC26_ALT_02');
        });
    }
}

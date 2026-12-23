<?php

namespace Tests\Browser\FR09;

use App\Enums\BloodComponent;
use App\Enums\BloodDonationStatus;
use App\Enums\BloodType;
use App\Enums\BloodUnitStatus;
use App\Enums\InventoryMutationType;
use App\Enums\Rhesus;
use Tests\Browser\FR03\Browser;

class TC26_ALT_03_Test extends DuskTestCase
{
    /**
     * TC26_ALT_03: Menguji transisi otomatis peringatan stok kritis setelah mutasi pengeluaran dan serap cepat IMLTD.
     */
    public function test_TC26_ALT_03_transisi_otomatis_alert_pasca_mutasi_dan_serap_cepat_imltd(): void
    {
        $unit1 = $this->createBloodUnit(['bag_barcode' => 'DC-BAG-TRN001']);
        $this->createBloodUnit(['bag_barcode' => 'DC-BAG-TRN002']);
        $this->createInventoryThreshold(BloodType::O, Rhesus::POSITIVE, BloodComponent::PRC, 2, 3);

        $clearedDonation = $this->createBloodDonation([
            'bag_barcode' => 'DC-FLB-CLR001',
            'blood_type' => BloodType::O->value,
            'rhesus' => Rhesus::POSITIVE->value,
            'component_type' => BloodComponent::PRC->value,
            'status' => BloodDonationStatus::IMLTD_CLEARED->value,
        ]);

        $this->browse(function (Browser $browser) use ($unit1, $clearedDonation) {
            $browser->loginAs($this->uddStaff)
                ->visit('/udd/inventory/mutations/create')
                ->select('blood_unit_id', (string) $unit1->id)
                ->select('mutation_type', InventoryMutationType::PATIENT_TRANSFUSION->value)
                ->type('recipient_name', 'Pasien IGD RSHS')
                ->press('Simpan Mutasi Stok')
                ->visit('/udd/inventory/alerts')
                ->assertSee($clearedDonation->bag_barcode)
                ->type('storage_unit_code', 'REF-PRC-01 / Rak A1')
                ->type('storage_temperature_c', '4.0')
                ->press('Serap ke Stok')
                ->assertSee('berhasil diserap ke REF-PRC-01 / Rak A1')
                ->screenshot('TC26_ALT_03');
        });

        $this->assertEquals(BloodDonationStatus::STORED_IN_INVENTORY, $clearedDonation->fresh()->status);
        $this->assertDatabaseHas('blood_units', [
            'bag_barcode' => 'DC-FLB-CLR001',
            'status' => BloodUnitStatus::AVAILABLE->value,
        ]);
    }
}

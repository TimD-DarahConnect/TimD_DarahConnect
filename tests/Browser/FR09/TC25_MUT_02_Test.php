<?php

namespace Tests\Browser\FR09;

use App\Enums\BloodUnitStatus;
use App\Enums\InventoryMutationType;
use Tests\Browser\FR03\Browser;

class TC25_MUT_02_Test extends DuskTestCase
{
    /**
     * TC25_MUT_02: Menguji pencatatan mutasi pengeluaran untuk Transfer Antar-UDD/Faskes dan Darah Rusak/Afkir.
     */
    public function test_TC25_MUT_02_petugas_udd_mencatat_mutasi_transfer_dan_afkir(): void
    {
        $transferUnit = $this->createBloodUnit([
            'bag_barcode' => 'DC-BAG-TRF001',
        ]);
        $discardUnit = $this->createBloodUnit([
            'bag_barcode' => 'DC-BAG-AFK001',
        ]);

        $this->browse(function (Browser $browser) use ($transferUnit, $discardUnit) {
            $browser->loginAs($this->uddStaff)
                ->visit('/udd/inventory/mutations/create')
                ->select('blood_unit_id', (string) $transferUnit->id)
                ->select('mutation_type', InventoryMutationType::INTER_UDD_TRANSFER->value)
                ->select('destination_facility_id', (string) $this->hospitalFacility->id)
                ->press('Simpan Mutasi Stok')
                ->assertSee('Telah Dikeluarkan')
                ->visit('/udd/inventory/mutations/create')
                ->select('blood_unit_id', (string) $discardUnit->id)
                ->select('mutation_type', InventoryMutationType::EXPIRED_DAMAGED->value)
                ->type('reason_notes', 'Kantong melewati masa simpan dan dimusnahkan sesuai SOP limbah medis B3.')
                ->press('Simpan Mutasi Stok')
                ->assertSee('Afkir / Dimusnahkan')
                ->screenshot('TC25_MUT_02');
        });

        $this->assertEquals(BloodUnitStatus::DISPENSED, $transferUnit->fresh()->status);
        $this->assertEquals(BloodUnitStatus::DISCARDED, $discardUnit->fresh()->status);
    }
}

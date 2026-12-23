<?php

namespace Tests\Browser\FR09;

use App\Enums\BloodUnitStatus;
use App\Enums\InventoryMutationType;
use Tests\Browser\FR03\Browser;

class TC25_MUT_01_Test extends DuskTestCase
{
    /**
     * TC25_MUT_01: Menguji pencatatan mutasi pengeluaran kantong darah untuk transfusi pasien dan sinkronisasi stok buku vs fisik.
     */
    public function test_TC25_MUT_01_petugas_udd_mencatat_mutasi_transfusi_pasien(): void
    {
        $unit = $this->createBloodUnit([
            'bag_barcode' => 'DC-BAG-SEED01',
            'status' => BloodUnitStatus::AVAILABLE->value,
        ]);

        $this->browse(function (Browser $browser) use ($unit) {
            $browser->loginAs($this->uddStaff)
                ->visit('/udd/inventory/mutations')
                ->clickLink('Catat Mutasi Keluar')
                ->assertPathIs('/udd/inventory/mutations/create')
                ->select('blood_unit_id', (string) $unit->id)
                ->select('mutation_type', InventoryMutationType::PATIENT_TRANSFUSION->value)
                ->type('recipient_name', 'Tn. Budi Santoso (IGD RSHS)')
                ->type('handover_temperature_c', '4.2')
                ->press('Simpan Mutasi Stok')
                ->assertSee('berhasil dicatat secara atomik')
                ->assertSee('Telah Dikeluarkan')
                ->visit('/udd/inventory/mutations')
                ->assertSee('DC-BAG-SEED01')
                ->screenshot('TC25_MUT_01');
        });

        $this->assertEquals(BloodUnitStatus::DISPENSED, $unit->fresh()->status);
    }
}

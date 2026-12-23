<?php

namespace Tests\Browser\FR09;

use App\Enums\InventoryMutationType;
use Tests\Browser\FR03\Browser;

class TC25_MUT_04_Test extends DuskTestCase
{
    /**
     * TC25_MUT_04: Menguji validasi kolom wajib per jenis mutasi dan isolasi fasilitas UDD pada buku mutasi.
     */
    public function test_TC25_MUT_04_validasi_kolom_wajib_dan_isolasi_fasilitas_udd(): void
    {
        $unit = $this->createBloodUnit([
            'bag_barcode' => 'DC-BAG-VAL001',
        ]);

        $mutation = $this->createInventoryMutation($unit);

        $this->browse(function (Browser $browser) use ($unit, $mutation) {
            $browser->loginAs($this->uddStaff)
                ->visit('/udd/inventory/mutations/create')
                ->select('blood_unit_id', (string) $unit->id)
                ->select('mutation_type', InventoryMutationType::PATIENT_TRANSFUSION->value)
                ->clear('recipient_name')
                ->press('Simpan Mutasi Stok')
                ->assertPathIs('/udd/inventory/mutations/create')
                ->assertSee('Nama pasien atau penerima wajib diisi untuk pengeluaran transfusi pasien.')
                ->loginAs($this->otherUddStaff)
                ->visit('/udd/inventory/mutations/'.$mutation->id)
                ->assertSee('403')
                ->screenshot('TC25_MUT_04');
        });
    }
}

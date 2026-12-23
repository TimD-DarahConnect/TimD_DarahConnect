<?php

namespace Tests\Browser\FR09;

use App\Enums\BloodUnitStatus;
use App\Enums\InventoryMutationType;
use Tests\Browser\FR03\Browser;

class TC25_MUT_03_Test extends DuskTestCase
{
    /**
     * TC25_MUT_03: Menguji pencegahan mutasi ganda pada kantong keluar/afkir dan kantong kedaluwarsa untuk pasien.
     */
    public function test_TC25_MUT_03_menolak_mutasi_ganda_dan_kantong_kedaluwarsa_untuk_pasien(): void
    {
        $dispensedUnit = $this->createBloodUnit([
            'bag_barcode' => 'DC-BAG-SEED11',
            'status' => BloodUnitStatus::DISPENSED->value,
        ]);

        $expiredUnit = $this->createBloodUnit([
            'bag_barcode' => 'DC-BAG-EXP001',
            'collection_date' => today()->subDays(45)->toDateString(),
            'expires_at' => today()->subDays(3)->toDateString(),
            'status' => BloodUnitStatus::AVAILABLE->value,
        ]);

        $this->browse(function (Browser $browser) use ($dispensedUnit, $expiredUnit) {
            $browser->loginAs($this->uddStaff)
                ->visit('/udd/inventory/mutations/create')
                ->assertDontSee($dispensedUnit->bag_barcode)
                ->select('blood_unit_id', (string) $expiredUnit->id)
                ->select('mutation_type', InventoryMutationType::PATIENT_TRANSFUSION->value)
                ->type('recipient_name', 'Pasien IGD')
                ->press('Simpan Mutasi Stok')
                ->assertPathIs('/udd/inventory/mutations/create')
                ->assertSee('telah melewati tanggal kedaluwarsa')
                ->screenshot('TC25_MUT_03');
        });

        // Verifikasi penolakan langsung via POST untuk kantong yang sudah dispensed
        $response = $this->actingAs($this->uddStaff)
            ->withSession(['_token' => 'dusk-csrf-token'])
            ->from(route('inventory.mutations.create'))
            ->post(route('inventory.mutations.store'), [
                '_token' => 'dusk-csrf-token',
                'blood_unit_id' => $dispensedUnit->id,
                'mutation_type' => InventoryMutationType::PATIENT_TRANSFUSION->value,
                'recipient_name' => 'Pasien Uji',
            ]);
        $response->assertRedirect(route('inventory.mutations.create'));
        $response->assertSessionHasErrors('blood_unit_id');
    }
}

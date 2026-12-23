<?php

namespace Tests\Browser\FR09;

use App\Enums\BloodComponent;
use App\Enums\BloodDonationStatus;
use App\Enums\BloodType;
use App\Enums\Rhesus;
use Tests\Browser\FR03\Browser;

class TC26_ALT_04_Test extends DuskTestCase
{
    /**
     * TC26_ALT_04: Menguji penolakan Serap Cepat non-IMLTD/duplikat/suhu invalid serta validasi warning < minimum.
     */
    public function test_TC26_ALT_04_menolak_serap_cepat_invalid_dan_ambang_batas_tidak_logis(): void
    {
        $awaitingDonation = $this->createBloodDonation([
            'bag_barcode' => 'DC-FLB-AWT001',
            'component_type' => BloodComponent::PRC->value,
            'status' => BloodDonationStatus::AWAITING_IMLTD->value,
        ]);

        $clearedDonation = $this->createBloodDonation([
            'bag_barcode' => 'DC-FLB-BADT01',
            'component_type' => BloodComponent::PRC->value,
            'status' => BloodDonationStatus::IMLTD_CLEARED->value,
        ]);

        // Penolakan serap cepat untuk donasi berstatus awaiting_imltd
        $respAwaiting = $this->actingAs($this->uddStaff)
            ->withSession(['_token' => 'dusk-csrf-token'])
            ->from(route('inventory.alerts.index'))
            ->post(route('inventory.alerts.intake'), [
                '_token' => 'dusk-csrf-token',
                'blood_donation_id' => $awaitingDonation->id,
                'storage_unit_code' => 'REF-PRC-01 / Rak A1',
                'storage_temperature_c' => 4.0,
            ]);
        $respAwaiting->assertRedirect(route('inventory.alerts.index'));
        $respAwaiting->assertSessionHasErrors('blood_donation_id');

        // Penolakan serap cepat untuk donasi dengan suhu di luar standar PRC (2-6 C)
        $respBadTemp = $this->actingAs($this->uddStaff)
            ->withSession(['_token' => 'dusk-csrf-token'])
            ->from(route('inventory.alerts.index'))
            ->post(route('inventory.alerts.intake'), [
                '_token' => 'dusk-csrf-token',
                'blood_donation_id' => $clearedDonation->id,
                'storage_unit_code' => 'REF-PRC-01 / Rak A1',
                'storage_temperature_c' => 10.0,
            ]);
        $respBadTemp->assertRedirect(route('inventory.alerts.index'));
        $respBadTemp->assertSessionHasErrors('storage_temperature_c');

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->uddStaff)
                ->visit('/udd/inventory/alerts')
                ->select('blood_type', BloodType::A->value)
                ->select('rhesus', Rhesus::POSITIVE->value)
                ->select('component_type', BloodComponent::PRC->value)
                ->type('minimum_safe_bags', '5')
                ->type('warning_buffer_bags', '4')
                ->press('Simpan Ambang Batas Harian')
                ->assertPathIs('/udd/inventory/alerts')
                ->assertSee('Batas buffer waspada harus lebih besar atau sama dengan batas minimum kritis.')
                ->screenshot('TC26_ALT_04');
        });
    }
}

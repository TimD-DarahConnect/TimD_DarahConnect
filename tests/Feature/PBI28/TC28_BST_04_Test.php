<?php

namespace Tests\Feature\PBI28;

use App\Enums\BastHandoverStatus;
use App\Enums\BloodUnitStatus;
use Tests\Feature\Concerns\InteractsWithAnieTestData;
use Tests\TestCase;

class TC28_BST_04_Test extends TestCase
{
    use InteractsWithAnieTestData;

    /**
     * TC28_BST_04: Proteksi kepemilikan akses dokumen/PDF BAST lintas pemohon/faskes & wajib centang konfirmasi.
     */
    public function test_TC28_BST_04_proteksi_kepemilikan_bast_lintas_user_dan_wajib_centang_konfirmasi(): void
    {
        $bloodRequest = $this->createBloodRequest();
        $dispensedUnit = $this->createBloodUnit(['status' => BloodUnitStatus::DISPENSED->value]);
        $compatibleXmt = $this->createCrossmatchTest($bloodRequest, $dispensedUnit);
        $bast = $this->createBastHandover($compatibleXmt);

        $this->actingAs($this->otherSeekerUser)->get(route('handovers.bast.show', $bast))->assertForbidden();
        $this->actingAs($this->otherSeekerUser)->get(route('handovers.bast.pdf', $bast))->assertForbidden();
        $this->actingAs($this->otherHospitalStaff)->get(route('handovers.bast.show', $bast))->assertForbidden();

        $this->actingAs($this->seekerUser)
            ->from(route('handovers.bast.show', $bast))
            ->post(route('handovers.bast.confirm', $bast), [
                'confirmation_notes' => 'Tanpa centang persetujuan.',
            ])
            ->assertRedirect(route('handovers.bast.show', $bast))
            ->assertSessionHasErrors(['confirm_receipt']);

        $this->assertSame(BastHandoverStatus::ISSUED_AWAITING_SIGNATURE, $bast->fresh()->status);
    }
}

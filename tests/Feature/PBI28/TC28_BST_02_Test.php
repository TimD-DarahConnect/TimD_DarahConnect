<?php

namespace Tests\Feature\PBI28;

use App\Enums\BastHandoverStatus;
use App\Enums\BloodUnitStatus;
use Tests\Feature\Concerns\InteractsWithAnieTestData;
use Tests\TestCase;

class TC28_BST_02_Test extends TestCase
{
    use InteractsWithAnieTestData;

    /**
     * TC28_BST_02: Konfirmasi tanda tangan digital BAST oleh pihak penerima / keluarga pasien.
     */
    public function test_TC28_BST_02_konfirmasi_tanda_tangan_digital_mengubah_status_menjadi_signed_completed(): void
    {
        $bloodRequest = $this->createBloodRequest();
        $dispensedUnit = $this->createBloodUnit(['status' => BloodUnitStatus::DISPENSED->value]);
        $compatibleXmt = $this->createCrossmatchTest($bloodRequest, $dispensedUnit);
        $bast = $this->createBastHandover($compatibleXmt, [
            'status' => BastHandoverStatus::ISSUED_AWAITING_SIGNATURE->value,
        ]);

        $this->actingAs($this->seekerUser)
            ->get(route('handovers.bast.show', $bast))
            ->assertOk()
            ->assertSee($bast->bast_number);

        $this->actingAs($this->seekerUser)
            ->post(route('handovers.bast.confirm', $bast), [
                'confirm_receipt' => '1',
                'confirmation_notes' => 'Diterima dengan baik di ruang rawat.',
            ])
            ->assertRedirect(route('handovers.bast.show', $bast))
            ->assertSessionHas('success');

        $freshBast = $bast->fresh();
        $this->assertSame(BastHandoverStatus::SIGNED_COMPLETED, $freshBast->status);
        $this->assertSame($this->seekerUser->id, $freshBast->confirmed_by_user_id);
        $this->assertNotNull($freshBast->recipient_signed_at);
    }
}

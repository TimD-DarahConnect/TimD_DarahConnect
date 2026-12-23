<?php

namespace Tests\Feature\PBI11;

use Tests\Feature\Concerns\InteractsWithAnieTestData;
use Tests\TestCase;

class TC11_BKM_01_Test extends TestCase
{
    use InteractsWithAnieTestData;

    /**
     * TC11_BKM_01: Pendonor menyimpan permohonan darah aktif dari katalog & membukanya di daftar tersimpan.
     */
    public function test_TC11_BKM_01_pendonor_menyimpan_permohonan_dan_membuka_daftar_tersimpan(): void
    {
        $activeRequest = $this->createBloodRequest([
            'request_code' => 'DC-REQ-SEED02',
        ]);

        $response = $this->actingAs($this->donorUser)
            ->postJson(route('discovery.bookmark.toggle', $activeRequest));

        $response->assertOk()
            ->assertJson([
                'bookmarked' => true,
                'count' => 1,
            ]);

        $this->assertDatabaseHas('blood_request_bookmarks', [
            'user_id' => $this->donorUser->id,
            'blood_request_id' => $activeRequest->id,
        ]);

        $this->actingAs($this->donorUser)
            ->get(route('discovery.index'))
            ->assertOk()
            ->assertSee('Tersimpan');

        $this->actingAs($this->donorUser)
            ->get(route('discovery.bookmarks'))
            ->assertOk()
            ->assertSee('Permohonan Darurat Tersimpan')
            ->assertSee($activeRequest->request_code);
    }
}

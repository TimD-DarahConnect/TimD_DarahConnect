<?php

namespace Tests\Feature\PBI11;

use App\Enums\BloodRequestStatus;
use Tests\Feature\Concerns\InteractsWithAnieTestData;
use Tests\TestCase;

class TC11_SHR_01_Test extends TestCase
{
    use InteractsWithAnieTestData;

    /**
     * TC11_SHR_01: Penyalinan info lengkap & tautan resmi kasus aktif serta akses publik tanpa login.
     */
    public function test_TC11_SHR_01_tautan_resmi_dapat_dibuka_publik_beserta_info_lengkap_dan_whatsapp(): void
    {
        $activeRequest = $this->createBloodRequest([
            'request_code' => 'DC-REQ-SHARE01',
        ]);

        $publicDetailUrl = route('discovery.show', $activeRequest);

        $this->get($publicDetailUrl)
            ->assertOk()
            ->assertSee($activeRequest->request_code)
            ->assertSee('[DarahConnect] Permohonan Darah Darurat')
            ->assertSee('wa.me')
            ->assertSee($publicDetailUrl, false);

        $expiredRequest = $this->createBloodRequest([
            'request_code' => 'DC-REQ-EXPSHR',
            'status' => BloodRequestStatus::EXPIRED->value,
        ]);

        $this->get(route('discovery.show', $expiredRequest))->assertNotFound();
    }
}

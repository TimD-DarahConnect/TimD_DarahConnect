<?php

namespace Tests\Browser\PBI11;

use App\Models\BloodRequest;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class TC11_SHR_01_Test extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    /**
     * TC11_SHR_01: Penyalinan info lengkap & tautan resmi kasus aktif serta akses publik oleh kerabat tanpa login.
     */
    public function test_TC11_SHR_01_akses_publik_tautan_resmi_dan_tombol_whatsapp(): void
    {
        $activeRequest = BloodRequest::where('request_code', 'DC-REQ-SEED02')->firstOrFail();

        $this->browse(function (Browser $browser) use ($activeRequest) {
            $browser->logout()
                ->visit("/donor/discovery/{$activeRequest->id}")
                ->waitFor('#copyOfficialLinkBtn')
                ->assertSee($activeRequest->request_code)
                ->assertSee('Salin Tautan Resmi')
                ->assertSee('Bagikan WhatsApp')
                ->assertPresent('a[href*="wa.me"]');

            $shareText = (string) $browser->attribute('#copyOfficialLinkBtn', 'data-share-url');
            $this->assertStringContainsString('[DarahConnect] Permohonan Darah Darurat', $shareText);
            $this->assertStringContainsString($activeRequest->request_code, $shareText);
        });
    }
}

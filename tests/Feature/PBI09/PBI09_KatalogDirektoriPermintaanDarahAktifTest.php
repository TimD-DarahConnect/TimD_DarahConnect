<?php

namespace Tests\Feature\PBI09;

use App\Enums\BloodRequestStatus;
use Tests\Feature\Concerns\InteractsWithAnieTestData;
use Tests\TestCase;

/**
 * FR-04 (PBI-09): Katalog Daftar Permohonan Darah Aktif (11 Test Case Satu per Satu)
 */
class PBI09_KatalogDirektoriPermintaanDarahAktifTest extends TestCase
{
    use InteractsWithAnieTestData;

    public function test_tc09_pos_01_melihat_daftar_katalog_permohonan_darah_aktif(): void
    {
        $response = $this->get(route('discovery.index'));

        $response->assertStatus(200);
        $response->assertViewIs('donor-discovery.index');
        $response->assertSee('Direktori Tanggap Darurat');
        $response->assertSee('Kebutuhan Darah Aktif Terverifikasi');
    }

    public function test_tc09_pos_02_melihat_ringkasan_statistik_kebutuhan_darah_darurat_pada_katalog(): void
    {
        $response = $this->get(route('discovery.index'));

        $response->assertStatus(200);
        $response->assertViewHas('summary');
        $response->assertSee('Kasus Aktif Sesuai Filter');
        $response->assertSee('Urgensi Kritis');
        $response->assertSee('Kantong Dibutuhkan');
        $response->assertSee('Faskes Terdekat');
    }

    public function test_tc09_pos_03_melihat_peta_sebaran_rumah_sakit_rujukan_pada_katalog(): void
    {
        $response = $this->get(route('discovery.index'));

        $response->assertStatus(200);
        $response->assertViewHas('mapMarkers');
        $response->assertSee('Peta Geospasial Faskes');
        $response->assertSee('Sebaran Rumah Sakit Rujukan');
        $response->assertSee('id="discoveryMap"', false);
    }

    public function test_tc09_pos_04_membuka_halaman_detail_permohonan_darah_pasien(): void
    {
        $activeRequest = $this->createBloodRequest(['request_code' => 'DC-REQ-PBI09-01']);

        $response = $this->get(route('discovery.show', ['bloodRequest' => $activeRequest->id]));

        $response->assertStatus(200);
        $response->assertViewIs('donor-discovery.show');
        $response->assertSee('Permohonan Transfusi Pasien');
        $response->assertSee('Progres Pemenuhan Kebutuhan Darah');
        $response->assertSee('Lokasi Donor / Rumah Sakit Rujukan');
    }

    public function test_tc09_pos_05_mengurutkan_katalog_berdasarkan_urgensi_dan_terdekat(): void
    {
        $response = $this->get(route('discovery.index', ['sort' => 'urgency_nearest']));

        $response->assertStatus(200);
        $this->assertSame('urgency_nearest', $response->viewData('sortBy'));
        $response->assertSee('Urgensi & Terdekat');
    }

    public function test_tc09_pos_06_mengurutkan_katalog_berdasarkan_jarak_terdekat(): void
    {
        $response = $this->get(route('discovery.index', ['sort' => 'nearest']));

        $response->assertStatus(200);
        $this->assertSame('nearest', $response->viewData('sortBy'));
        $response->assertSee('Jarak Terdekat');
    }

    public function test_tc09_pos_07_mengurutkan_katalog_berdasarkan_prioritas_klinis(): void
    {
        $response = $this->get(route('discovery.index', ['sort' => 'urgency']));

        $response->assertStatus(200);
        $this->assertSame('urgency', $response->viewData('sortBy'));
        $response->assertSee('Prioritas Klinis');
    }

    public function test_tc09_pos_08_mengurutkan_katalog_berdasarkan_tenggat_terdekat(): void
    {
        $response = $this->get(route('discovery.index', ['sort' => 'deadline']));

        $response->assertStatus(200);
        $this->assertSame('deadline', $response->viewData('sortBy'));
        $response->assertSee('Tenggat Terdekat');
    }

    public function test_tc09_neg_01_mengakses_halaman_detail_permohonan_darah_dengan_id_tidak_terdaftar(): void
    {
        $this->get('/donor/discovery/999999')->assertStatus(404);
    }

    public function test_tc09_neg_02_mengakses_halaman_detail_permohonan_darah_yang_belum_berstatus_aktif(): void
    {
        $inactiveRequest = $this->createBloodRequest([
            'request_code' => 'DC-REQ-PBI09-EXP',
            'status' => BloodRequestStatus::EXPIRED->value,
        ]);

        $this->get(route('discovery.show', ['bloodRequest' => $inactiveRequest->id]))->assertStatus(404);
    }

    public function test_tc09_neg_03_mengakses_katalog_dengan_parameter_penyortiran_tidak_valid_pada_url(): void
    {
        $response = $this->get(route('discovery.index', ['sort' => 'invalid_sort_key']));

        $response->assertStatus(200);
        $this->assertSame('urgency_nearest', $response->viewData('sortBy'));
    }
}

<?php

namespace Tests\Feature\PBI10;

use App\Enums\BloodType;
use App\Enums\Rhesus;
use App\Enums\UserRole;
use App\Models\Region;
use App\Models\User;
use Tests\Feature\Concerns\InteractsWithAnieTestData;
use Tests\TestCase;

/**
 * FR-04 (PBI-10): Multi-Filter Kompatibilitas Transfusi, Komponen, dan Wilayah (11 Test Case Satu per Satu)
 */
class PBI10_MultiFilterKompatibilitasTransfusiTest extends TestCase
{
    use InteractsWithAnieTestData;

    public function test_tc10_pos_01_memfilter_permohonan_berdasarkan_golongan_darah_abo_pendonor(): void
    {
        $response = $this->get(route('discovery.index', ['blood_type' => 'O']));

        $response->assertStatus(200);
        $this->assertSame('O', $response->viewData('bloodTypeFilter'));
        $this->assertTrue($response->viewData('hasActiveFilters'));
        $response->assertSee('Matriks Kompatibilitas Transfusi Aktif');
    }

    public function test_tc10_pos_02_memfilter_permohonan_berdasarkan_faktor_rhesus_pendonor(): void
    {
        $response = $this->get(route('discovery.index', ['rhesus' => '+']));

        $response->assertStatus(200);
        $this->assertSame('+', $response->viewData('rhesusFilter'));
        $this->assertTrue($response->viewData('hasActiveFilters'));
    }

    public function test_tc10_pos_03_memfilter_permohonan_berdasarkan_jenis_komponen_darah(): void
    {
        $response = $this->get(route('discovery.index', ['component' => 'PRC']));

        $response->assertStatus(200);
        $this->assertSame('PRC', $response->viewData('componentFilter'));
        $this->assertTrue($response->viewData('hasActiveFilters'));
    }

    public function test_tc10_pos_04_memfilter_permohonan_berdasarkan_metode_golongan_pasien_spesifik_identik(): void
    {
        $response = $this->get(route('discovery.index', [
            'match_mode' => 'exact',
            'blood_type' => 'O',
        ]));

        $response->assertStatus(200);
        $this->assertSame('exact', $response->viewData('matchMode'));
        $this->assertSame('O', $response->viewData('bloodTypeFilter'));
    }

    public function test_tc10_pos_05_memfilter_permohonan_berdasarkan_wilayah_kabupaten_kota_rumah_sakit(): void
    {
        $region = Region::first();
        $regionId = $region?->id;

        $response = $this->get(route('discovery.index', array_filter(['region_id' => $regionId])));

        $response->assertStatus(200);
        $this->assertSame($regionId, $response->viewData('regionIdFilter'));
    }

    public function test_tc10_pos_06_mencari_permohonan_menggunakan_kata_kunci_pada_kolom_pencarian(): void
    {
        $response = $this->get(route('discovery.index', ['q' => 'RS']));

        $response->assertStatus(200);
        $this->assertSame('RS', $response->viewData('searchQuery'));
        $this->assertTrue($response->viewData('hasActiveFilters'));
    }

    public function test_tc10_pos_07_menggunakan_tombol_pintas_filter_cepat_kompatibel_darah_saya(): void
    {
        $response = $this->actingAs($this->donorUser)->get(route('discovery.index'));

        $response->assertStatus(200);
        $response->assertSee('Filter Cepat Profil Anda:');
        $response->assertSee('Kompatibel Darah Saya (O+)');
    }

    public function test_tc10_pos_08_mereset_seluruh_filter_aktif_menggunakan_tombol_reset_semua_filter(): void
    {
        $response = $this->get(route('discovery.index'));

        $response->assertStatus(200);
        $this->assertSame('', $response->viewData('bloodTypeFilter'));
        $this->assertSame('', $response->viewData('rhesusFilter'));
        $this->assertSame('', $response->viewData('componentFilter'));
        $this->assertFalse($response->viewData('hasActiveFilters'));
    }

    public function test_tc10_neg_01_memasang_filter_dengan_kriteria_yang_tidak_memiliki_data_permohonan_cocok(): void
    {
        $response = $this->get(route('discovery.index', [
            'q' => 'KATA_KUNCI_TIDAK_ADA_DI_DATABASE_99999',
        ]));

        $response->assertStatus(200);
        $this->assertCount(0, $response->viewData('requests'));
        $response->assertSee('Tidak Ada Permohonan Aktif yang Cocok');
    }

    public function test_tc10_neg_02_memasukkan_parameter_filter_golongan_darah_tidak_valid_pada_url(): void
    {
        $response = $this->get(route('discovery.index', ['blood_type' => 'X']));

        $response->assertStatus(200);
        $this->assertSame('', $response->viewData('bloodTypeFilter'));
        $this->assertFalse($response->viewData('hasActiveFilters'));
    }

    public function test_tc10_neg_03_memeriksa_tombol_reset_semua_filter_disembunyikan_saat_katalog_belum_diberi_filter(): void
    {
        $response = $this->get(route('discovery.index'));

        $response->assertStatus(200);
        $this->assertFalse($response->viewData('hasActiveFilters'));
        $response->assertDontSee('Reset Semua Filter');
    }
}

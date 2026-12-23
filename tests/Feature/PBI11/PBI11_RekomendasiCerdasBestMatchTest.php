<?php

namespace Tests\Feature\PBI11;

use App\Enums\BloodComponent;
use App\Enums\BloodType;
use App\Enums\Rhesus;
use App\Enums\UrgencyLevel;
use App\Enums\UserRole;
use App\Models\BloodRequest;
use App\Models\Region;
use App\Models\User;
use App\Services\DonorDiscovery\BestMatchRecommendationService;
use App\Services\DonorDiscovery\TransfusionCompatibilityService;
use Illuminate\Support\Carbon;
use Tests\Feature\Concerns\InteractsWithAnieTestData;
use Tests\TestCase;

/**
 * FR-04 (PBI-11): Tab Rekomendasi Cerdas (Best Match) (11 Test Case Satu per Satu)
 */
class PBI11_RekomendasiCerdasBestMatchTest extends TestCase
{
    use InteractsWithAnieTestData {
        setUp as protected setUpAnieData;
    }

    private BestMatchRecommendationService $bestMatchService;

    protected function setUp(): void
    {
        $this->setUpAnieData();
        $this->bestMatchService = new BestMatchRecommendationService(new TransfusionCompatibilityService());
    }

    public function test_tc11_pos_01_membuka_tab_rekomendasi_cerdas_best_match_sebagai_pendonor_terautentikasi(): void
    {
        $response = $this->actingAs($this->donorUser)->get(route('discovery.index', ['tab' => 'best_match']));

        $response->assertStatus(200);
        $this->assertSame('best_match', $response->viewData('activeTab'));
        $response->assertSee('Rekomendasi Cerdas (Best Match)');
        $response->assertSee('Pencocokan Cerdas Berbasis Profil');
        $response->assertSee('Profil Aktif: Golongan O+');
    }

    public function test_tc11_pos_02_melihat_urutan_prioritas_pasien_kritis_berdasarkan_skor_kecocokan_tertinggi(): void
    {
        $donor = new User([
            'role' => UserRole::PENDONOR->value,
            'blood_type' => BloodType::O->value,
            'rhesus' => Rhesus::POSITIVE->value,
        ]);

        $reqStandard = new BloodRequest([
            'blood_type' => BloodType::O->value,
            'rhesus' => Rhesus::POSITIVE->value,
            'component_type' => BloodComponent::PRC->value,
            'urgency_level' => UrgencyLevel::STANDARD->value,
            'bags_needed' => 1,
            'bags_fulfilled' => 0,
        ]);
        $reqStandard->id = 1;
        $reqStandard->setAttribute('distance_km', 20.0);

        $reqCritical = new BloodRequest([
            'blood_type' => BloodType::O->value,
            'rhesus' => Rhesus::POSITIVE->value,
            'component_type' => BloodComponent::PRC->value,
            'urgency_level' => UrgencyLevel::CRITICAL->value,
            'hemoglobin_level' => 6.0,
            'bags_needed' => 3,
            'bags_fulfilled' => 0,
        ]);
        $reqCritical->id = 2;
        $reqCritical->setAttribute('distance_km', 2.0);

        $ranked = $this->bestMatchService->rankForDonor($donor, collect([$reqStandard, $reqCritical]));

        $this->assertSame(2, $ranked->first()->id);
        $this->assertGreaterThan(
            $ranked->last()->getAttribute('best_match_meta')['score'],
            $ranked->first()->getAttribute('best_match_meta')['score']
        );
    }

    public function test_tc11_pos_03_melihat_label_alasan_rekomendasi_pada_kartu_permohonan_best_match(): void
    {
        $donor = new User([
            'role' => UserRole::PENDONOR->value,
            'blood_type' => BloodType::O->value,
            'rhesus' => Rhesus::POSITIVE->value,
        ]);

        $request = new BloodRequest([
            'blood_type' => BloodType::O->value,
            'rhesus' => Rhesus::POSITIVE->value,
            'component_type' => BloodComponent::PRC->value,
            'urgency_level' => UrgencyLevel::CRITICAL->value,
            'hemoglobin_level' => 6.4,
            'bags_needed' => 2,
            'bags_fulfilled' => 0,
        ]);
        $request->setAttribute('distance_km', 2.5);
        $request->setAttribute('distance_label', '2.5 km');

        $scoreMeta = $this->bestMatchService->scoreRequestForDonor($donor, $request);

        $this->assertTrue($scoreMeta['eligible']);
        $this->assertNotEmpty($scoreMeta['reasons']);
    }

    public function test_tc11_pos_04_memfilter_daftar_rekomendasi_best_match_berdasarkan_jenis_komponen_darah(): void
    {
        $response = $this->actingAs($this->donorUser)->get(route('discovery.index', [
            'tab' => 'best_match',
            'component' => 'PRC',
        ]));

        $response->assertStatus(200);
        $this->assertSame('best_match', $response->viewData('activeTab'));
        $this->assertSame('PRC', $response->viewData('componentFilter'));
    }

    public function test_tc11_pos_05_memfilter_daftar_rekomendasi_best_match_berdasarkan_wilayah_kabupaten_kota(): void
    {
        $region = Region::first();
        $regionId = $region?->id;

        $response = $this->actingAs($this->donorUser)->get(route('discovery.index', array_filter([
            'tab' => 'best_match',
            'region_id' => $regionId,
        ])));

        $response->assertStatus(200);
        $this->assertSame('best_match', $response->viewData('activeTab'));
        $this->assertSame($regionId, $response->viewData('regionIdFilter'));
    }

    public function test_tc11_pos_06_menampilkan_catatan_medis_masa_pemulihan_bagi_pendonor_dengan_riwayat_kurang_60_hari(): void
    {
        $this->donorUser->update(['last_donated_at' => Carbon::today()->subDays(25)]);

        $response = $this->actingAs($this->donorUser)->get(route('discovery.index', ['tab' => 'best_match']));

        $response->assertStatus(200);
        $this->assertTrue($response->viewData('bestMatchReadiness')['cooldown_active']);
        $response->assertSee('Catatan medis: riwayat donor terakhir Anda tercatat 25 hari lalu.');
    }

    public function test_tc11_pos_07_menampilkan_status_siap_donor_tanpa_peringatan_jeda_bagi_pendonor_riwayat_lebih_60_hari(): void
    {
        $this->donorUser->update(['last_donated_at' => Carbon::today()->subDays(65)]);

        $response = $this->actingAs($this->donorUser)->get(route('discovery.index', ['tab' => 'best_match']));

        $response->assertStatus(200);
        $this->assertFalse($response->viewData('bestMatchReadiness')['cooldown_active']);
        $response->assertDontSee('Catatan medis: riwayat donor terakhir Anda tercatat');
    }

    public function test_tc11_neg_01_pembatasan_akses_tab_rekomendasi_cerdas_best_match_bagi_pengunjung_tamu(): void
    {
        $response = $this->get(route('discovery.index', ['tab' => 'best_match']));

        $response->assertStatus(200);
        $this->assertSame('guest', $response->viewData('bestMatchReadiness')['state']);
        $response->assertSee('Masuk untuk Mengaktifkan Rekomendasi Cerdas');
        $response->assertSee('Masuk sebagai Pendonor');
    }

    public function test_tc11_neg_02_pembatasan_akses_tab_rekomendasi_cerdas_best_match_bagi_pengguna_peran_pencari_darah(): void
    {
        $response = $this->actingAs($this->seekerUser)->get(route('discovery.index', ['tab' => 'best_match']));

        $response->assertStatus(200);
        $this->assertSame('non_donor', $response->viewData('bestMatchReadiness')['state']);
        $response->assertSee('Khusus Profil Relawan Pendonor');
    }

    public function test_tc11_neg_03_penanganan_akun_pendonor_yang_belum_melengkapi_profil_golongan_darah_pada_tab_best_match(): void
    {
        $this->donorUser->update(['blood_type' => null, 'rhesus' => null]);

        $response = $this->actingAs($this->donorUser)->get(route('discovery.index', ['tab' => 'best_match']));

        $response->assertStatus(200);
        $this->assertSame('incomplete_profile', $response->viewData('bestMatchReadiness')['state']);
        $response->assertSee('Profil Golongan Darah Belum Lengkap');
    }

    public function test_tc11_neg_04_menampilkan_pesan_kosong_saat_tidak_ada_permohonan_yang_kompatibel_pada_tab_best_match(): void
    {
        $response = $this->actingAs($this->donorUser)->get(route('discovery.index', [
            'tab' => 'best_match',
            'q' => 'KASUS_TIDAK_KOMPATIBEL_99999',
        ]));

        $response->assertStatus(200);
        $this->assertCount(0, $response->viewData('requests'));
        $response->assertSee('Belum Ada Permohonan Darurat yang Kompatibel');
    }
}

<?php

namespace Tests\Browser\ClinicalDonation;

use App\Enums\DonorBookingStatus;
use App\Enums\PhysicalExaminationStatus;
use App\Models\DonorBooking;
use App\Models\PhysicalExamination;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PhysicalExaminationTest extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    /**
     * TC21_PHE_01: Fast-Track Check-In kode tiket booking dan pencatatan Pemeriksaan Fisik Lolos Layak Flebotomi.
     */
    public function test_udd_staff_can_lookup_booking_and_record_eligible_physical_examination(): void
    {
        $uddStaff = User::where('email', 'udd.bandung@darahconnect.id')->firstOrFail();
        $booking = DonorBooking::with('donor')->where('booking_code', 'DC-BKG-SEED01')->firstOrFail();

        $booking->update(['status' => DonorBookingStatus::CONFIRMED->value]);
        $booking->donor->update(['last_donated_at' => null]);

        $this->browse(function (Browser $browser) use ($uddStaff, $booking) {
            $browser->loginAs($uddStaff)
                ->visit('/udd/clinical/examinations')
                ->assertSee('Pemeriksaan Fisik Pra-Donor')
                ->type('lookup_code', $booking->booking_code)
                ->press('Cari & Periksa')
                ->waitForLocation('/udd/clinical/examinations/create')
                ->assertPathIs('/udd/clinical/examinations/create')
                ->assertQueryStringHas('booking_id', (string) $booking->id)
                ->assertSee('terverifikasi! Lanjutkan pencatatan vital pra-donor.')
                ->type('systolic_bp', '120')
                ->type('diastolic_bp', '80')
                ->type('hemoglobin_level', '14.2')
                ->type('weight_kg', '65.0')
                ->type('body_temperature_c', '36.6')
                ->type('pulse_bpm', '76')
                ->check('#arm_skin_healthy')
                ->press('Simpan Hasil Pemeriksaan')
                ->waitForText('LOLOS!')
                ->assertSee('LOLOS!')
                ->assertSee('Lolos Layak Flebotomi')
                ->assertSee('450 ml');
        });

        $this->assertSame(
            DonorBookingStatus::CHECKED_IN,
            $booking->fresh()->status
        );
    }

    /**
     * TC21_PHE_02: Evaluasi penundaan medis otomatis pada batas bawah ambang kelayakan PMI (Hb 12.4 g/dL & BB 44.9 kg).
     */
    public function test_physical_examination_defers_donor_below_pmi_hemoglobin_and_weight_boundaries(): void
    {
        $uddStaff = User::where('email', 'udd.bandung@darahconnect.id')->firstOrFail();
        $donor = User::where('email', 'pendonor@darahconnect.id')->firstOrFail();
        $donor->update(['last_donated_at' => null]);

        $this->browse(function (Browser $browser) use ($uddStaff, $donor) {
            $browser->loginAs($uddStaff)
                ->visit('/udd/clinical/examinations/create')
                ->select('donor_id', (string) $donor->id)
                ->type('systolic_bp', '120')
                ->type('diastolic_bp', '80')
                ->type('hemoglobin_level', '12.4')
                ->type('weight_kg', '44.9')
                ->type('body_temperature_c', '36.6')
                ->type('pulse_bpm', '76')
                ->check('#arm_skin_healthy')
                ->press('Simpan Hasil Pemeriksaan')
                ->waitForText('Ditunda Sementara')
                ->assertSee('Ditunda Sementara')
                ->assertSee('Kadar Hemoglobin 12.4 g/dL terlalu rendah')
                ->assertSee('Berat badan 44.9 kg belum mencapai batas minimal keselamatan donor');
        });

        $latestExam = PhysicalExamination::where('donor_id', $donor->id)->latest('id')->firstOrFail();
        $this->assertSame(PhysicalExaminationStatus::DEFERRED_TEMPORARY, $latestExam->eligibility_status);
        $this->assertNotNull($latestExam->deferred_until);
    }

    /**
     * TC21_PHE_03: Validasi batas instrumen medis (Sistolik < 50, Hb < 5.0) dan aturan logis tekanan darah (diastolik < sistolik).
     */
    public function test_physical_examination_rejects_out_of_instrument_range_and_invalid_bp_relation(): void
    {
        $uddStaff = User::where('email', 'udd.bandung@darahconnect.id')->firstOrFail();
        $donor = User::where('email', 'pendonor@darahconnect.id')->firstOrFail();

        $this->browse(function (Browser $browser) use ($uddStaff, $donor) {
            $browser->loginAs($uddStaff)
                ->visit('/udd/clinical/examinations/create')
                ->select('donor_id', (string) $donor->id)
                ->type('systolic_bp', '49')
                ->type('diastolic_bp', '120')
                ->type('hemoglobin_level', '4.9')
                ->type('weight_kg', '60.0')
                ->type('body_temperature_c', '36.6')
                ->type('pulse_bpm', '76')
                ->press('Simpan Hasil Pemeriksaan')
                ->waitForText('Periksa kembali data pemeriksaan fisik:')
                ->assertPathIs('/udd/clinical/examinations/create')
                ->assertSee('Nilai tekanan darah sistolik tidak valid (minimal 50 mmHg).')
                ->assertSee('Tekanan darah diastolik harus lebih rendah dari tekanan darah sistolik.')
                ->assertSee('Nilai kadar Hb tidak valid (minimal 5.0 g/dL).');
        });
    }

    /**
     * TC21_PHE_04: Validasi pencarian kode tiket / QR tidak terdaftar pada Fast-Track Check-In.
     */
    public function test_fast_track_lookup_rejects_unregistered_ticket_code(): void
    {
        $uddStaff = User::where('email', 'udd.bandung@darahconnect.id')->firstOrFail();

        $this->browse(function (Browser $browser) use ($uddStaff) {
            $browser->loginAs($uddStaff)
                ->visit('/udd/clinical/examinations')
                ->type('lookup_code', 'DC-BKG-TIDAKADA')
                ->press('Cari & Periksa')
                ->waitForText('Kode tiket booking atau komitmen tidak ditemukan.')
                ->assertPathIs('/udd/clinical/examinations')
                ->assertSee('Kode tiket booking atau komitmen tidak ditemukan.');
        });
    }

    /**
     * TC21_PHE_05: Penundaan otomatis karena jeda pemulihan < 60 hari dan override Penundaan Permanen oleh dokter.
     */
    public function test_physical_examination_enforces_60_day_recovery_and_permanent_deferral_override(): void
    {
        $uddStaff = User::where('email', 'udd.bandung@darahconnect.id')->firstOrFail();
        $recentDonor = User::where('email', 'pendonor@darahconnect.id')->firstOrFail();
        $recentDonor->update(['last_donated_at' => today()->subDays(20)->toDateString()]);

        $eligibleDonor = User::where('email', 'relawan.bandung@darahconnect.id')->firstOrFail();
        $eligibleDonor->update(['last_donated_at' => null]);

        $this->browse(function (Browser $browser) use ($uddStaff, $recentDonor, $eligibleDonor) {
            // Bagian 1: Tanda vital normal tetapi jeda donasi baru 20 hari (< 60 hari) -> Ditunda Sementara
            $browser->loginAs($uddStaff)
                ->visit('/udd/clinical/examinations/create')
                ->select('donor_id', (string) $recentDonor->id)
                ->type('systolic_bp', '120')
                ->type('diastolic_bp', '80')
                ->type('hemoglobin_level', '14.0')
                ->type('weight_kg', '60.0')
                ->type('body_temperature_c', '36.5')
                ->type('pulse_bpm', '75')
                ->check('#arm_skin_healthy')
                ->press('Simpan Hasil Pemeriksaan')
                ->waitForText('Ditunda Sementara')
                ->assertSee('Ditunda Sementara')
                ->assertSee('Jeda pemulihan antar-donasi belum mencapai 60 hari');

            // Bagian 2: Tanda vital normal tetapi dokter mengaktifkan override Penundaan Permanen -> Tidak Layak Medis
            $browser->visit('/udd/clinical/examinations/create')
                ->select('donor_id', (string) $eligibleDonor->id)
                ->type('systolic_bp', '120')
                ->type('diastolic_bp', '80')
                ->type('hemoglobin_level', '14.0')
                ->type('weight_kg', '62.0')
                ->type('body_temperature_c', '36.5')
                ->type('pulse_bpm', '74')
                ->check('#arm_skin_healthy')
                ->check('#override_deferral_type')
                ->press('Simpan Hasil Pemeriksaan')
                ->waitForText('Tidak Layak Medis')
                ->assertSee('Tidak Layak Medis');
        });

        $permanentExam = PhysicalExamination::where('donor_id', $eligibleDonor->id)->latest('id')->firstOrFail();
        $this->assertSame(PhysicalExaminationStatus::DEFERRED_PERMANENT, $permanentExam->eligibility_status);
        $this->assertNull($permanentExam->recommended_bag_volume_ml);
        $this->assertNull($permanentExam->deferred_until);
    }

    /**
     * TC21_PHE_06: Proteksi lintas peran (pendonor -> 403) dan isolasi fasilitas UDD lain (UDD DKI -> 403).
     */
    public function test_role_protection_and_cross_facility_isolation_on_physical_examinations(): void
    {
        $donor = User::where('email', 'pendonor@darahconnect.id')->firstOrFail();
        $otherUddStaff = User::where('email', 'udd.jakarta@darahconnect.id')->firstOrFail();
        $bandungExam = PhysicalExamination::where('exam_code', 'DC-EXM-SEED01')->firstOrFail();

        $this->browse(function (Browser $browser) use ($donor, $otherUddStaff, $bandungExam) {
            $browser->loginAs($donor)
                ->visit('/udd/clinical/examinations')
                ->assertSee('403');

            $browser->loginAs($otherUddStaff)
                ->visit('/udd/clinical/examinations/'.$bandungExam->id)
                ->assertSee('403');
        });
    }
}

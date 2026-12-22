<?php

namespace Tests\Browser\ClinicalDonation;

use App\Enums\BloodDonationStatus;
use App\Enums\ImltdOutcome;
use App\Models\BloodDonation;
use App\Models\ImltdScreening;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ImltdScreeningTest extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    /**
     * TC23_IMS_01: Pencatatan Uji Saring Lab IMLTD dengan seluruh 4 parameter Non-Reaktif (LOLOS AMAN).
     */
    public function test_analyst_can_clear_blood_bag_when_all_four_imltd_parameters_are_non_reactive(): void
    {
        $uddStaff = User::where('email', 'udd.bandung@darahconnect.id')->firstOrFail();
        $pendingDonation = BloodDonation::where('bag_barcode', 'DC-FLB-SEED01')->firstOrFail();

        $this->browse(function (Browser $browser) use ($uddStaff, $pendingDonation) {
            $browser->loginAs($uddStaff)
                ->visit('/udd/clinical/screenings/create')
                ->select('blood_donation_id', (string) $pendingDonation->id)
                ->select('test_method', ImltdScreening::METHOD_CHLIA_ELISA)
                ->select('hiv_result', ImltdScreening::RESULT_NON_REACTIVE)
                ->select('hbsag_result', ImltdScreening::RESULT_NON_REACTIVE)
                ->select('hcv_result', ImltdScreening::RESULT_NON_REACTIVE)
                ->select('syphilis_result', ImltdScreening::RESULT_NON_REACTIVE)
                ->type('lab_notes', 'Pembacaan alat ChLIA normal, seluruh 4 parameter Non-Reaktif.')
                ->assertSee('Pratinjau Keputusan: LOLOS AMAN (Non-Reaktif).')
                ->press('Simpan & Kunci Hasil Lab IMLTD')
                ->waitForText('NON-REAKTIF (LOLOS AMAN)')
                ->assertSee('NON-REAKTIF (LOLOS AMAN)')
                ->assertSee('Lolos Aman (Non-Reaktif)');
        });

        $this->assertSame(BloodDonationStatus::IMLTD_CLEARED, $pendingDonation->fresh()->status);

        $screening = ImltdScreening::where('blood_donation_id', $pendingDonation->id)->firstOrFail();
        $this->assertSame(ImltdOutcome::CLEARED, $screening->outcome);
        $this->assertNull($screening->disposal_protocol_code);
    }

    /**
     * TC23_IMS_02: Penegakan aturan Zero-Tolerance saat 1 parameter terdeteksi Reaktif dengan auto-generate kode B3.
     */
    public function test_zero_tolerance_quarantines_bag_and_generates_b3_code_when_any_marker_is_reactive(): void
    {
        $uddStaff = User::where('email', 'udd.bandung@darahconnect.id')->firstOrFail();
        $pendingDonation = BloodDonation::where('bag_barcode', 'DC-FLB-SEED01')->firstOrFail();

        $this->browse(function (Browser $browser) use ($uddStaff, $pendingDonation) {
            $browser->loginAs($uddStaff)
                ->visit('/udd/clinical/screenings/create')
                ->select('blood_donation_id', (string) $pendingDonation->id)
                ->select('test_method', ImltdScreening::METHOD_CHLIA_ELISA)
                ->select('hiv_result', ImltdScreening::RESULT_NON_REACTIVE)
                ->select('hbsag_result', ImltdScreening::RESULT_REACTIVE)
                ->select('hcv_result', ImltdScreening::RESULT_NON_REACTIVE)
                ->select('syphilis_result', ImltdScreening::RESULT_NON_REACTIVE)
                ->assertSee('PERINGATAN ZERO-TOLERANCE (1 parameter reaktif/grayzone)')
                ->press('Simpan & Kunci Hasil Lab IMLTD')
                ->waitForText('Hepatitis B (HBsAg): Reaktif')
                ->assertSee('PERINGATAN ZERO-TOLERANCE')
                ->assertSee('BA-AFKIR-')
                ->assertSee('Hepatitis B (HBsAg): Reaktif');
        });

        $this->assertSame(BloodDonationStatus::QUARANTINED_DISPOSED, $pendingDonation->fresh()->status);

        $screening = ImltdScreening::where('blood_donation_id', $pendingDonation->id)->firstOrFail();
        $this->assertSame(ImltdOutcome::QUARANTINED_DISPOSED, $screening->outcome);
        $this->assertStringStartsWith('BA-AFKIR-', (string) $screening->disposal_protocol_code);
    }

    /**
     * TC23_IMS_03: Penegakan aturan Zero-Tolerance saat 1 parameter bernilai Grayzone dengan kode Berita Acara B3 manual.
     */
    public function test_zero_tolerance_quarantines_bag_on_grayzone_and_normalizes_manual_b3_code(): void
    {
        $uddStaff = User::where('email', 'udd.bandung@darahconnect.id')->firstOrFail();
        $pendingDonation = BloodDonation::where('bag_barcode', 'DC-FLB-SEED01')->firstOrFail();

        $this->browse(function (Browser $browser) use ($uddStaff, $pendingDonation) {
            $browser->loginAs($uddStaff)
                ->visit('/udd/clinical/screenings/create')
                ->select('blood_donation_id', (string) $pendingDonation->id)
                ->select('test_method', ImltdScreening::METHOD_NAT_PCR)
                ->select('hiv_result', ImltdScreening::RESULT_NON_REACTIVE)
                ->select('hbsag_result', ImltdScreening::RESULT_NON_REACTIVE)
                ->select('hcv_result', ImltdScreening::RESULT_GRAYZONE)
                ->select('syphilis_result', ImltdScreening::RESULT_NON_REACTIVE)
                ->type('disposal_protocol_code', 'ba-afkir-lab01')
                ->assertSee('PERINGATAN ZERO-TOLERANCE (1 parameter reaktif/grayzone)')
                ->press('Simpan & Kunci Hasil Lab IMLTD')
                ->waitForText('BA-AFKIR-LAB01')
                ->assertSee('PERINGATAN ZERO-TOLERANCE')
                ->assertSee('BA-AFKIR-LAB01')
                ->assertSee('Hepatitis C (Anti-HCV): Grayzone');
        });

        $this->assertSame(BloodDonationStatus::QUARANTINED_DISPOSED, $pendingDonation->fresh()->status);

        $screening = ImltdScreening::where('blood_donation_id', $pendingDonation->id)->firstOrFail();
        $this->assertSame(ImltdOutcome::QUARANTINED_DISPOSED, $screening->outcome);
        $this->assertSame('BA-AFKIR-LAB01', $screening->disposal_protocol_code);
    }

    /**
     * TC23_IMS_04: Validasi batas panjang maksimal kode B3 (max:64) dan catatan analis (max:1000).
     */
    public function test_imltd_screening_validates_max_length_for_disposal_code_and_lab_notes(): void
    {
        $uddStaff = User::where('email', 'udd.bandung@darahconnect.id')->firstOrFail();
        $pendingDonation = BloodDonation::where('bag_barcode', 'DC-FLB-SEED01')->firstOrFail();

        $tooLongDisposalCode = str_repeat('B', 65);
        $tooLongLabNotes = str_repeat('A', 1001);

        $this->browse(function (Browser $browser) use ($uddStaff, $pendingDonation, $tooLongDisposalCode, $tooLongLabNotes) {
            $browser->loginAs($uddStaff)
                ->visit('/udd/clinical/screenings/create')
                ->script("document.querySelector('form[action*=\"/udd/clinical/screenings\"]').noValidate = true;");

            $browser->select('blood_donation_id', (string) $pendingDonation->id)
                ->select('test_method', ImltdScreening::METHOD_CHLIA_ELISA)
                ->select('hiv_result', ImltdScreening::RESULT_REACTIVE)
                ->select('hbsag_result', ImltdScreening::RESULT_NON_REACTIVE)
                ->select('hcv_result', ImltdScreening::RESULT_NON_REACTIVE)
                ->select('syphilis_result', ImltdScreening::RESULT_NON_REACTIVE)
                ->value('#disposal_protocol_code', $tooLongDisposalCode)
                ->value('#lab_notes', $tooLongLabNotes)
                ->press('Simpan & Kunci Hasil Lab IMLTD')
                ->waitFor('#disposal_protocol_code.is-invalid')
                ->assertPathIs('/udd/clinical/screenings/create')
                ->assertPresent('#disposal_protocol_code.is-invalid')
                ->assertPresent('#lab_notes.is-invalid')
                ->assertSee('64')
                ->assertSee('1000');
        });
    }

    /**
     * TC23_IMS_05: Penguncian hasil final IMLTD (anti re-screening) dan isolasi fasilitas UDD lain (403).
     */
    public function test_imltd_screening_prevents_rescreening_and_blocks_cross_facility_access(): void
    {
        $uddStaff = User::where('email', 'udd.bandung@darahconnect.id')->firstOrFail();
        $otherUddStaff = User::where('email', 'udd.jakarta@darahconnect.id')->firstOrFail();
        $alreadyScreenedBag = BloodDonation::where('bag_barcode', 'DC-FLB-SEED02')->firstOrFail();
        $existingScreening = ImltdScreening::where('blood_donation_id', $alreadyScreenedBag->id)->firstOrFail();

        $this->browse(function (Browser $browser) use ($uddStaff, $otherUddStaff, $alreadyScreenedBag, $existingScreening) {
            // 1. Kantong yang sudah final tidak tampil di antrean & ditolak jika dipaksa dikirim ulang
            $browser->loginAs($uddStaff)
                ->visit('/udd/clinical/screenings/create')
                ->assertDontSee($alreadyScreenedBag->bag_barcode);

            $browser->script(sprintf(
                "const sel = document.getElementById('blood_donation_id'); const opt = new Option('Already Screened', '%d', true, true); sel.add(opt); sel.form.noValidate = true;",
                $alreadyScreenedBag->id
            ));
            $browser->press('Simpan & Kunci Hasil Lab IMLTD')
                ->waitForText("Kantong {$alreadyScreenedBag->bag_barcode} sudah memiliki hasil uji saring Lab IMLTD final.")
                ->assertPathIs('/udd/clinical/screenings/create')
                ->assertSee("Kantong {$alreadyScreenedBag->bag_barcode} sudah memiliki hasil uji saring Lab IMLTD final.");

            // 2. Petugas UDD DKI ditolak (403) saat membuka laporan Lab IMLTD milik UDD Bandung
            $browser->loginAs($otherUddStaff)
                ->visit('/udd/clinical/screenings/'.$existingScreening->id)
                ->assertSee('403');
        });
    }

    /**
     * TC23_IMS_06: Filter & pencarian buku besar Lab IMLTD serta proteksi peran non-UDD (403).
     */
    public function test_imltd_screening_ledger_filter_and_non_udd_role_protection(): void
    {
        $uddStaff = User::where('email', 'udd.bandung@darahconnect.id')->firstOrFail();
        $donor = User::where('email', 'pendonor@darahconnect.id')->firstOrFail();

        $this->browse(function (Browser $browser) use ($uddStaff, $donor) {
            // 1. Filter cocok pada buku besar Lab IMLTD
            $browser->loginAs($uddStaff)
                ->visit('/udd/clinical/screenings?outcome=cleared&q=IMLTD-SEED-001')
                ->assertSee('IMLTD-SEED-001')
                ->assertSee('DC-FLB-SEED02');

            // 2. Filter tidak cocok menampilkan empty state
            $browser->visit('/udd/clinical/screenings?outcome=quarantined_disposed&q=IMLTD-SEED-001')
                ->assertSee('Belum ada laporan uji saring Lab IMLTD sesuai filter.');

            // 3. Peran pendonor ditolak 403
            $browser->loginAs($donor)
                ->visit('/udd/clinical/screenings')
                ->assertSee('403');
        });
    }
}

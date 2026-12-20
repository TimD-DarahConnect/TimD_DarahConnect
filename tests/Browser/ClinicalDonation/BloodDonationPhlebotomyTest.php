<?php

namespace Tests\Browser\ClinicalDonation;

use App\Enums\BloodDonationStatus;
use App\Enums\DonorBookingStatus;
use App\Models\BloodDonation;
use App\Models\DonorBooking;
use App\Models\PhysicalExamination;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class BloodDonationPhlebotomyTest extends DuskTestCase
{
    use DatabaseTruncation;

    protected bool $seed = true;

    /**
     * TC22_FLT_01: Pencatatan Flebotomi lengkap, pembuatan barcode kantong SVG, sinkronisasi cooldown & penutupan booking.
     */
    public function test_udd_staff_can_record_phlebotomy_and_synchronize_donor_and_booking(): void
    {
        $uddStaff = User::where('email', 'udd.bandung@darahconnect.id')->firstOrFail();
        $eligibleExam = PhysicalExamination::with(['donor', 'booking'])
            ->where('exam_code', 'DC-EXM-SEED01')
            ->firstOrFail();

        if ($eligibleExam->booking) {
            $eligibleExam->booking->update(['status' => DonorBookingStatus::CHECKED_IN->value]);
        }
        $eligibleExam->donor->update(['last_donated_at' => null]);

        $this->browse(function (Browser $browser) use ($uddStaff, $eligibleExam) {
            $browser->loginAs($uddStaff)
                ->visit('/udd/clinical/donations/create')
                ->select('physical_examination_id', (string) $eligibleExam->id)
                ->type('bag_barcode', 'DC-FLB-261217-UJI01')
                ->select('component_type', 'PRC')
                ->select('bag_type', BloodDonation::BAG_TRIPLE)
                ->select('volume_ml', '350')
                ->type('duration_minutes', '10')
                ->select('venipuncture_arm', 'left')
                ->select('donor_reaction', BloodDonation::REACTION_NONE)
                ->type('reaction_notes', 'Aliran darah lancar, pendonor beristirahat 15 menit tanpa keluhan.')
                ->press('Simpan Flebotomi & Cetak Label Barcode')
                ->waitForText('Flebotomi selesai dicatat dengan barcode kantong DC-FLB-261217-UJI01 (350 ml PRC).')
                ->assertSee('Flebotomi selesai dicatat dengan barcode kantong DC-FLB-261217-UJI01 (350 ml PRC).')
                ->assertSee('Menunggu Uji Lab IMLTD')
                ->assertPresent('svg[aria-label="Barcode Kantong DC-FLB-261217-UJI01"]');
        });

        $donation = BloodDonation::where('bag_barcode', 'DC-FLB-261217-UJI01')->firstOrFail();
        $this->assertSame(BloodDonationStatus::AWAITING_IMLTD, $donation->status);
        $this->assertNotNull($eligibleExam->donor->fresh()->last_donated_at);

        if ($eligibleExam->booking) {
            $this->assertSame(
                DonorBookingStatus::COMPLETED,
                DonorBooking::findOrFail($eligibleExam->booking->id)->status
            );
        }
    }

    /**
     * TC22_FLT_02: Validasi keunikan dan format karakter nomor barcode fisik kantong darah.
     */
    public function test_phlebotomy_rejects_illegal_format_and_duplicate_bag_barcode(): void
    {
        $uddStaff = User::where('email', 'udd.bandung@darahconnect.id')->firstOrFail();
        $eligibleExam = PhysicalExamination::where('exam_code', 'DC-EXM-SEED01')->firstOrFail();
        $existingDonation = BloodDonation::where('bag_barcode', 'DC-FLB-SEED01')->firstOrFail();

        $this->browse(function (Browser $browser) use ($uddStaff, $eligibleExam, $existingDonation) {
            // 1. Format karakter ilegal (spasi & simbol)
            $browser->loginAs($uddStaff)
                ->visit('/udd/clinical/donations/create')
                ->script("document.querySelector('form[action*=\"/udd/clinical/donations\"]').noValidate = true;");

            $browser->select('physical_examination_id', (string) $eligibleExam->id)
                ->type('bag_barcode', 'BAG #01!')
                ->select('component_type', 'PRC')
                ->select('bag_type', BloodDonation::BAG_TRIPLE)
                ->select('volume_ml', '350')
                ->type('duration_minutes', '10')
                ->press('Simpan Flebotomi & Cetak Label Barcode')
                ->waitForText('Nomor barcode kantong hanya boleh berisi huruf kapital, angka, tanda hubung (-), atau garis bawah (_).')
                ->assertPathIs('/udd/clinical/donations/create')
                ->assertSee('Nomor barcode kantong hanya boleh berisi huruf kapital, angka, tanda hubung (-), atau garis bawah (_).');

            // 2. Duplikasi barcode yang sudah terdaftar
            $browser->script("document.querySelector('form[action*=\"/udd/clinical/donations\"]').noValidate = true;");
            $browser->select('physical_examination_id', (string) $eligibleExam->id)
                ->type('bag_barcode', $existingDonation->bag_barcode)
                ->type('duration_minutes', '10')
                ->press('Simpan Flebotomi & Cetak Label Barcode')
                ->waitForText('Nomor barcode kantong darah ini sudah digunakan pada pengambilan sebelumnya.')
                ->assertPathIs('/udd/clinical/donations/create')
                ->assertSee('Nomor barcode kantong darah ini sudah digunakan pada pengambilan sebelumnya.');
        });
    }

    /**
     * TC22_FLT_03: Validasi batas durasi penyadapan (3-45 menit) dan panjang minimal barcode (min:6).
     */
    public function test_phlebotomy_validates_duration_and_barcode_length_boundaries(): void
    {
        $uddStaff = User::where('email', 'udd.bandung@darahconnect.id')->firstOrFail();
        $eligibleExam = PhysicalExamination::where('exam_code', 'DC-EXM-SEED01')->firstOrFail();

        $this->browse(function (Browser $browser) use ($uddStaff, $eligibleExam) {
            // 1. Min - 1: Barcode 5 karakter & Durasi 2 menit
            $browser->loginAs($uddStaff)
                ->visit('/udd/clinical/donations/create')
                ->script("document.querySelector('form[action*=\"/udd/clinical/donations\"]').noValidate = true;");

            $browser->select('physical_examination_id', (string) $eligibleExam->id)
                ->type('bag_barcode', 'FLB01')
                ->type('duration_minutes', '2')
                ->press('Simpan Flebotomi & Cetak Label Barcode')
                ->waitForText('Durasi penyadapan minimal 3 menit.')
                ->assertPathIs('/udd/clinical/donations/create')
                ->assertPresent('#bag_barcode.is-invalid')
                ->assertSee('Durasi penyadapan minimal 3 menit.');

            // 2. Max + 1: Durasi 46 menit
            $browser->script("document.querySelector('form[action*=\"/udd/clinical/donations\"]').noValidate = true;");
            $browser->select('physical_examination_id', (string) $eligibleExam->id)
                ->type('bag_barcode', 'DC-FLB-261217-MAX46')
                ->type('duration_minutes', '46')
                ->press('Simpan Flebotomi & Cetak Label Barcode')
                ->waitForText('Durasi penyadapan maksimal 45 menit.')
                ->assertPathIs('/udd/clinical/donations/create')
                ->assertSee('Durasi penyadapan maksimal 45 menit.');
        });
    }

    /**
     * TC22_FLT_04: Pencegahan flebotomi pada pendonor tertunda (deferred) dan pencegahan pencatatan ganda (double collection).
     */
    public function test_phlebotomy_rejects_deferred_and_already_collected_examinations(): void
    {
        $uddStaff = User::where('email', 'udd.bandung@darahconnect.id')->firstOrFail();
        $deferredExam = PhysicalExamination::where('exam_code', 'DC-EXM-SEED02')->firstOrFail();
        $alreadyCollectedExam = PhysicalExamination::where('exam_code', 'DC-EXM-SEED03')->firstOrFail();

        $this->browse(function (Browser $browser) use ($uddStaff, $deferredExam, $alreadyCollectedExam) {
            $browser->loginAs($uddStaff)
                ->visit('/udd/clinical/donations/create')
                ->assertDontSee($deferredExam->exam_code)
                ->assertDontSee($alreadyCollectedExam->exam_code);

            // 1. Paksa kirim ID pemeriksaan berstatus deferred_temporary
            $browser->script(sprintf(
                "const sel = document.getElementById('physical_examination_id'); const opt = new Option('Deferred', '%d', true, true); sel.add(opt); sel.form.noValidate = true;",
                $deferredExam->id
            ));
            $browser->type('bag_barcode', 'DC-FLB-261217-DEF01')
                ->type('duration_minutes', '10')
                ->press('Simpan Flebotomi & Cetak Label Barcode')
                ->waitForText('Pendonor dengan status penundaan klinis tidak dapat diproses ke ruang flebotomi.')
                ->assertPathIs('/udd/clinical/donations/create')
                ->assertSee('Pendonor dengan status penundaan klinis tidak dapat diproses ke ruang flebotomi.');

            // 2. Paksa kirim ID pemeriksaan yang sudah pernah diflebotomi (double collection)
            $browser->script(sprintf(
                "const sel = document.getElementById('physical_examination_id'); const opt = new Option('Collected', '%d', true, true); sel.add(opt); sel.form.noValidate = true;",
                $alreadyCollectedExam->id
            ));
            $browser->type('bag_barcode', 'DC-FLB-261217-DUP01')
                ->type('duration_minutes', '10')
                ->press('Simpan Flebotomi & Cetak Label Barcode')
                ->waitForText('Pemeriksaan fisik ini sudah memiliki catatan pengambilan darah (flebotomi).')
                ->assertPathIs('/udd/clinical/donations/create')
                ->assertSee('Pemeriksaan fisik ini sudah memiliki catatan pengambilan darah (flebotomi).');
        });
    }

    /**
     * TC22_FLT_05: Otorisasi isolasi fasilitas UDD saat mengakses detail flebotomi milik UDD lain (403).
     */
    public function test_other_udd_staff_cannot_access_another_facility_phlebotomy_record(): void
    {
        $otherUddStaff = User::where('email', 'udd.jakarta@darahconnect.id')->firstOrFail();
        $bandungDonation = BloodDonation::where('bag_barcode', 'DC-FLB-SEED01')->firstOrFail();

        $this->browse(function (Browser $browser) use ($otherUddStaff, $bandungDonation) {
            $browser->loginAs($otherUddStaff)
                ->visit('/udd/clinical/donations/'.$bandungDonation->id)
                ->assertSee('403');
        });
    }
}

<?php

namespace Tests\Browser\FR03;

use App\Enums\BloodRequestStatus;
use App\Enums\BloodType;
use App\Enums\UrgencyLevel;
use App\Enums\VerificationDecision;
use App\Models\RequestVerification;

class TC08_HIS_01_Test extends DuskTestCase
{
    /**
     * TC08_HIS_01: Menguji tampilan, filter, dan detail Riwayat Verifikasi Permohonan Darah.
     */
    public function test_TC08_HIS_01_petugas_udd_melihat_dan_memfilter_riwayat_verifikasi(): void
    {
        $approvedRequest = $this->createBloodRequest([
            'request_code' => 'DC-REQ-HIS001',
            'patient_name' => 'Ny. Aminah Wijaya',
            'blood_type' => BloodType::O->value,
            'urgency_level' => UrgencyLevel::CRITICAL->value,
            'status' => BloodRequestStatus::ACTIVE->value,
            'verified_by' => $this->uddStaff->id,
            'verified_at' => now()->subMinutes(10),
            'expires_at' => now()->addDays(2),
            'verification_notes' => 'Surat rujukan DPJP lengkap dan terverifikasi resmi.',
        ]);

        RequestVerification::create([
            'blood_request_id' => $approvedRequest->id,
            'reviewer_id' => $this->uddStaff->id,
            'decision' => VerificationDecision::APPROVED->value,
            'previous_status' => BloodRequestStatus::PENDING_VERIFICATION->value,
            'resulting_status' => BloodRequestStatus::ACTIVE->value,
            'expires_at' => $approvedRequest->expires_at,
            'notes' => 'Surat rujukan DPJP lengkap dan terverifikasi resmi.',
            'decided_at' => now()->subMinutes(10),
        ]);

        $rejectedRequest = $this->createBloodRequest([
            'request_code' => 'DC-REQ-HIS002',
            'patient_name' => 'Tn. Rahmat Hidayat',
            'blood_type' => BloodType::A->value,
            'urgency_level' => UrgencyLevel::STANDARD->value,
            'status' => BloodRequestStatus::REJECTED->value,
            'verified_by' => $this->uddStaff->id,
            'verified_at' => now()->subHours(2),
            'verification_notes' => 'Surat rujukan tidak memiliki stempel resmi rumah sakit.',
        ]);

        $this->browse(function (Browser $browser) use ($approvedRequest, $rejectedRequest) {
            $browser->loginAs($this->uddStaff)
                ->visit('/udd/verifications')
                ->clickLink('Riwayat Verifikasi')
                ->assertPathIs('/udd/verifications')
                ->assertQueryStringHas('queue', 'reviewed')
                ->assertSee($approvedRequest->request_code)
                ->assertSee($rejectedRequest->request_code)
                ->assertSee('Diverifikasi:')
                ->assertSee('Catatan UDD:')
                ->visit('/udd/verifications?queue=reviewed&urgency=critical&blood_type=O&q=DC-REQ-HIS001')
                ->assertSee($approvedRequest->request_code)
                ->assertDontSee($rejectedRequest->request_code)
                ->clickLink('Tinjau Kasus')
                ->assertPathIs('/udd/verifications/'.$approvedRequest->id)
                ->assertSee('Riwayat Verifikasi Petugas UDD')
                ->assertSee('Disetujui & Dipublikasikan')
                ->assertSee('Surat rujukan DPJP lengkap dan terverifikasi resmi.')
                ->screenshot('TC08_HIS_01');
        });
    }
}

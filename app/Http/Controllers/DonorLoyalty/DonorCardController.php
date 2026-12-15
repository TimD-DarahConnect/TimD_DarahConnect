<?php

namespace App\Http\Controllers\DonorLoyalty;

use App\Enums\DonorBookingStatus;
use App\Http\Controllers\Controller;
use App\Models\DonorBooking;
use App\Services\DonorLoyalty\DonorCardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DonorCardController extends Controller
{
    public function __construct(
        private readonly DonorCardService $cardService
    ) {}

    /**
     * Display the authenticated donor's Apple Wallet-style E-Donor Card with encrypted QR Code.
     */
    public function show(Request $request): View
    {
        $donor = $request->user()->load('region');
        $card = $this->cardService->issueOrRetrieveForDonor($donor);
        $card->setRelation('donor', $donor);

        $verifiedDonationsCount = $this->countVerifiedDonations($donor->id);

        return view('donor-loyalty.card', [
            'donor' => $donor,
            'card' => $card,
            'qrSvg' => $this->cardService->generateQrSvg($card, 224),
            'readiness' => $card->readiness_status,
            'verifiedDonationsCount' => $verifiedDonationsCount,
        ]);
    }

    /**
     * Rotate the donor's encrypted QR Code security token on demand.
     */
    public function rotate(Request $request): RedirectResponse
    {
        $donor = $request->user();
        $card = $this->cardService->issueOrRetrieveForDonor($donor);
        $updated = $this->cardService->rotateToken($card);

        return redirect()
            ->route('loyalty.card')
            ->with(
                'success',
                "Token keamanan QR E-Donor Card ({$updated->card_number}) telah diperbarui (#{$updated->short_signature}). Tangkap layar QR sebelumnya kini tidak berlaku."
            );
    }

    /**
     * Verify an encrypted E-Donor Card QR payload or card number at UDD check-in counter.
     */
    public function verify(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'card_payload' => ['required', 'string', 'max:2048'],
        ], [
            'card_payload.required' => 'Masukkan nomor E-Donor Card atau hasil pindai QR Code terenkripsi.',
        ]);

        $card = $this->cardService->verifyEncryptedPayload((string) $validated['card_payload']);

        if ($card === null) {
            if ($request->wantsJson()) {
                return response()->json([
                    'verified' => false,
                    'message' => 'E-Donor Card tidak valid, telah dirotasi, atau tidak aktif.',
                ], 422);
            }

            return back()->with('error', 'E-Donor Card tidak valid, token QR telah dirotasi, atau kartu sedang tidak aktif.');
        }

        if ($request->wantsJson()) {
            return response()->json([
                'verified' => true,
                'card_number' => $card->card_number,
                'donor_id' => $card->donor_id,
                'donor_name' => $card->donor?->name,
                'blood_group' => $card->donor?->blood_group_label,
                'readiness' => $card->readiness_status,
            ]);
        }

        if (Route::has('clinical.examinations.create')) {
            return redirect()
                ->route('clinical.examinations.create', ['donor_id' => $card->donor_id])
                ->with('success', "E-Donor Card {$card->card_number} ({$card->donor?->name}) terverifikasi sah! Lanjutkan pemeriksaan fisik pra-donor.");
        }

        return back()->with('success', "E-Donor Card {$card->card_number} ({$card->donor?->name}) terverifikasi sah.");
    }

    private function countVerifiedDonations(int $donorId): int
    {
        if (Schema::hasTable('blood_donations')) {
            return (int) DB::table('blood_donations')
                ->where('donor_id', $donorId)
                ->count();
        }

        return DonorBooking::forDonor($donorId)
            ->where('status', DonorBookingStatus::COMPLETED->value)
            ->count();
    }
}

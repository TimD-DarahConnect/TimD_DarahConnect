<?php

namespace App\Http\Controllers\DonorLoyalty;

use App\Http\Controllers\Controller;
use App\Models\DonorMilestone;
use App\Services\DonorLoyalty\DonorCardService;
use App\Services\DonorLoyalty\DonorMilestoneService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DonorMilestoneController extends Controller
{
    public function __construct(
        private readonly DonorMilestoneService $milestoneService,
        private readonly DonorCardService $cardService
    ) {}

    /**
     * Display the authenticated donor's earned milestone badges and progress toward upcoming tiers.
     */
    public function index(Request $request): View
    {
        $donor = $request->user()->load('region');
        $card = $this->cardService->issueOrRetrieveForDonor($donor);
        $evaluation = $this->milestoneService->syncAndEvaluateMilestones($donor);

        return view('donor-loyalty.milestones', [
            'donor' => $donor,
            'card' => $card,
            'evaluation' => $evaluation,
        ]);
    }

    /**
     * Generate and download the official A4 Landscape PDF E-Certificate for an earned milestone badge.
     */
    public function downloadCertificate(Request $request, DonorMilestone $milestone): Response
    {
        $donor = $request->user()->load('region');
        if ((int) $milestone->donor_id !== (int) $donor->id) {
            abort(403, 'Anda hanya dapat mengunduh E-Sertifikat penghargaan milik akun Anda sendiri.');
        }

        $card = $this->cardService->issueOrRetrieveForDonor($donor);
        $qrDataUri = $this->milestoneService->generateCertificateQrDataUri($milestone, 124);

        $pdf = Pdf::loadView('donor-loyalty.certificate-pdf', [
            'donor' => $donor,
            'card' => $card,
            'milestone' => $milestone,
            'qrDataUri' => $qrDataUri,
        ])->setPaper('a4', 'landscape');

        $filename = preg_replace('/[^A-Za-z0-9\-_]/', '_', $milestone->certificate_number).'.pdf';

        return $pdf->download($filename);
    }
}

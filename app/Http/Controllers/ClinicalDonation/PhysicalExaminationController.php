<?php

namespace App\Http\Controllers\ClinicalDonation;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClinicalDonation\StorePhysicalExaminationRequest;
use App\Models\PhysicalExamination;
use App\Services\ClinicalDonation\PhysicalExaminationWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PhysicalExaminationController extends Controller
{
    public function __construct(
        private readonly PhysicalExaminationWorkflowService $workflowService
    ) {}

    /**
     * Display UDD pre-donor physical examination queue, fast-track QR lookup, and examination log.
     */
    public function index(Request $request): View
    {
        $viewData = $this->workflowService->buildIndexViewData(
            $request->user(),
            (string) $request->query('status', 'all'),
            trim((string) $request->query('q', ''))
        );

        return view('clinical-donations.examinations.index', $viewData);
    }

    /**
     * Fast-track check-in lookup using QR JSON payload, booking code (DC-BKG-...), or pledge code (DC-PLG-...).
     */
    public function lookup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'lookup_code' => 'required|string|max:500',
        ], [
            'lookup_code.required' => 'Masukkan kode tiket booking, kode komitmen, atau hasil pindai QR Code terlebih dahulu.',
        ]);

        $result = $this->workflowService->lookupFastTrackTicket($request->user(), (string) $validated['lookup_code']);

        if ($result['matched']) {
            return redirect()
                ->route('clinical.examinations.create', $result['params'])
                ->with($result['flash_type'], $result['message']);
        }

        return back()->withInput()->with($result['flash_type'], $result['message']);
    }

    /**
     * Show the pre-donor physical examination form (supports prefill from booking, commitment, or walk-in).
     */
    public function create(Request $request): View
    {
        return view(
            'clinical-donations.examinations.create',
            $this->workflowService->buildCreateViewData($request, $request->user())
        );
    }

    /**
     * Evaluate and store a pre-donor physical examination record atomically.
     */
    public function store(StorePhysicalExaminationRequest $request): RedirectResponse
    {
        $staff = $request->user();
        $facility = $this->workflowService->resolveStaffFacility($staff);

        if ($facility === null) {
            return back()->with('error', 'Akun petugas belum terhubung ke fasilitas UDD aktif.');
        }

        $examination = $this->workflowService->recordExamination($staff, $facility, $request->validated());
        $examination->loadMissing('donor');

        $flashType = $examination->isEligible() ? 'success' : 'warning';
        $flashMessage = $examination->isEligible()
            ? "Pemeriksaan fisik ({$examination->exam_code}) LOLOS! {$examination->donor?->name} layak melanjutkan tindakan flebotomi (rekomendasi kantong {$examination->recommended_bag_volume_ml} ml)."
            : "Pemeriksaan fisik ({$examination->exam_code}) tercatat berstatus {$examination->eligibility_status->label()}. Pendonor belum dapat dilanjutkan ke kursi flebotomi.";

        return redirect()
            ->route('clinical.examinations.show', $examination)
            ->with($flashType, $flashMessage);
    }

    /**
     * Display detailed physical examination outcome and per-parameter medical evaluation.
     */
    public function show(Request $request, PhysicalExamination $examination): View
    {
        $staff = $request->user();
        if ($staff->isUddStaff() && $staff->facility_id && (int) $examination->facility_id !== (int) $staff->facility_id) {
            abort(403, 'Anda tidak berwenang melihat rekam pemeriksaan fisik milik fasilitas UDD lain.');
        }

        $examination->load([
            'facility.region',
            'examiner',
            'donor.region',
            'booking.schedule',
            'booking.session',
            'commitment.bloodRequest.facility',
        ]);

        return view('clinical-donations.examinations.show', [
            'examination' => $examination,
            'vitalChecks' => $this->workflowService->evaluateStoredExamination($examination),
        ]);
    }
}

<?php

namespace App\Http\Controllers\TransfusionHandover;

use App\Enums\BastHandoverStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\TransfusionHandover\StoreBastHandoverRequest;
use App\Models\BastHandover;
use App\Models\CrossmatchTest;
use App\Models\Facility;
use App\Models\User;
use App\Services\TransfusionHandover\BastHandoverService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BastHandoverController extends Controller
{
    public function __construct(
        private readonly BastHandoverService $bastService
    ) {}

    /**
     * Display digital BAST handover documents (facility staff queue or patient requester's own documents).
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $isStaff = $user->isHospitalStaff() || $user->isUddStaff() || $user->isAdmin();
        $facility = $user->facility_id ? Facility::find($user->facility_id) : null;

        $statusFilter = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('q', ''));

        $bastQuery = BastHandover::query()
            ->with(['bloodRequest', 'bloodUnit', 'crossmatchTest', 'facility', 'staff'])
            ->latest('staff_signed_at');

        if ($user->isSeeker()) {
            $bastQuery->forRequester($user->id);
        } elseif (($user->isHospitalStaff() || $user->isUddStaff()) && $facility !== null) {
            $bastQuery->forFacility($facility->id);
        }

        if ($statusFilter !== 'all' && in_array($statusFilter, BastHandoverStatus::values(), true)) {
            $bastQuery->where('status', $statusFilter);
        }

        if ($search !== '') {
            $bastQuery->where(function ($q) use ($search): void {
                $q->where('bast_number', 'like', "%{$search}%")
                    ->orWhere('recipient_name', 'like', "%{$search}%")
                    ->orWhereHas('bloodUnit', fn ($uq) => $uq->where('bag_barcode', 'like', "%{$search}%"))
                    ->orWhereHas('bloodRequest', fn ($rq) => $rq->where('request_code', 'like', "%{$search}%")->orWhere('patient_name', 'like', "%{$search}%"));
            });
        }

        $handovers = $bastQuery->paginate(10)->withQueryString();

        // Compatible crossmatches still awaiting BAST issuance (visible to staff only)
        $readyCrossmatches = collect();
        if ($isStaff) {
            $readyQuery = CrossmatchTest::query()
                ->with(['bloodRequest', 'bloodUnit', 'facility'])
                ->compatible()
                ->whereNotExists(function ($sub): void {
                    $sub->select(DB::raw(1))
                        ->from('bast_handovers')
                        ->whereColumn('bast_handovers.crossmatch_test_id', 'crossmatch_tests.id');
                })
                ->latest('tested_at');

            if (($user->isHospitalStaff() || $user->isUddStaff()) && $facility !== null) {
                $readyQuery->forFacility($facility->id);
            }

            $readyCrossmatches = $readyQuery->limit(10)->get();
        }

        $summaryBase = BastHandover::query();
        if ($user->isSeeker()) {
            $summaryBase->forRequester($user->id);
        } elseif (($user->isHospitalStaff() || $user->isUddStaff()) && $facility !== null) {
            $summaryBase->forFacility($facility->id);
        }

        $summary = [
            'total_bast' => (clone $summaryBase)->count(),
            'signed_completed' => (clone $summaryBase)->where('status', BastHandoverStatus::SIGNED_COMPLETED->value)->count(),
            'awaiting_signature' => (clone $summaryBase)->where('status', BastHandoverStatus::ISSUED_AWAITING_SIGNATURE->value)->count(),
            'ready_crossmatches' => $readyCrossmatches->count(),
        ];

        return view('transfusion-handovers.bast.index', [
            'handovers' => $handovers,
            'readyCrossmatches' => $readyCrossmatches,
            'summary' => $summary,
            'facility' => $facility,
            'isStaff' => $isStaff,
            'statuses' => BastHandoverStatus::cases(),
            'statusFilter' => $statusFilter,
            'search' => $search,
        ]);
    }

    /**
     * Show the BAST issuance form for compatible crossmatch tests.
     */
    public function create(Request $request): View
    {
        $staff = $request->user();
        $facility = $staff->facility_id ? Facility::find($staff->facility_id) : null;

        $readyQuery = CrossmatchTest::query()
            ->with(['bloodRequest.requester', 'bloodUnit', 'facility'])
            ->compatible()
            ->whereNotExists(function ($sub): void {
                $sub->select(DB::raw(1))
                    ->from('bast_handovers')
                    ->whereColumn('bast_handovers.crossmatch_test_id', 'crossmatch_tests.id');
            })
            ->latest('tested_at');

        if (($staff->isHospitalStaff() || $staff->isUddStaff()) && $facility !== null) {
            $readyQuery->forFacility($facility->id);
        }

        $readyCrossmatches = $readyQuery->limit(50)->get();

        $selectedCrossmatch = null;
        if ($request->filled('crossmatch_id')) {
            $selectedCrossmatch = $readyCrossmatches->firstWhere('id', (int) $request->query('crossmatch_id'));
        }

        return view('transfusion-handovers.bast.create', [
            'readyCrossmatches' => $readyCrossmatches,
            'selectedCrossmatch' => $selectedCrossmatch,
            'facility' => $facility,
            'relationshipOptions' => BastHandover::relationshipOptions(),
        ]);
    }

    /**
     * Issue and persist a new digital BAST record, atomically dispensing the matched blood unit.
     */
    public function store(StoreBastHandoverRequest $request): RedirectResponse
    {
        $staff = $request->user();
        $crossmatch = CrossmatchTest::with(['bloodRequest', 'bloodUnit', 'facility'])
            ->findOrFail((int) $request->validated('crossmatch_test_id'));

        if (($staff->isHospitalStaff() || $staff->isUddStaff()) && $staff->facility_id && $crossmatch->facility_id !== $staff->facility_id) {
            abort(403, 'Anda hanya dapat menerbitkan BAST untuk uji crossmatch di fasilitas Anda.');
        }

        $bast = $this->bastService->issueBast($crossmatch, $staff, $request->validated());

        return redirect()
            ->route('handovers.bast.show', $bast)
            ->with(
                'success',
                "BAST Digital {$bast->bast_number} berhasil diterbitkan. Dokumen resmi PDF dan kode QR verifikasi kini siap digunakan."
            );
    }

    /**
     * Display the digital BAST document, QR verification stamp, and signature confirmation panel.
     */
    public function show(Request $request, BastHandover $bast): View
    {
        $this->authorizeAccess($request->user(), $bast);

        $bast->load([
            'bloodRequest.requester',
            'bloodRequest.facility',
            'bloodUnit.facility',
            'crossmatchTest.tester',
            'facility',
            'staff',
            'confirmedByUser',
        ]);

        return view('transfusion-handovers.bast.show', [
            'bast' => $bast,
            'qrSvg' => $this->bastService->generateVerificationQrSvg($bast, 156),
            'canConfirmSignature' => ! $bast->isSignedCompleted(),
        ]);
    }

    /**
     * Digitally countersign a BAST document by the patient family requester or counter staff.
     */
    public function confirmSignature(Request $request, BastHandover $bast): RedirectResponse
    {
        $this->authorizeAccess($request->user(), $bast);

        $validated = $request->validate([
            'confirm_receipt' => ['accepted'],
            'confirmation_notes' => ['nullable', 'string', 'max:500'],
        ], [
            'confirm_receipt.accepted' => 'Centang pernyataan konfirmasi penerimaan kantong darah terlebih dahulu.',
        ]);

        $this->bastService->confirmRecipientSignature(
            $bast,
            $request->user(),
            $validated['confirmation_notes'] ?? null
        );

        return redirect()
            ->route('handovers.bast.show', $bast)
            ->with('success', "Tanda tangan digital penerima pada {$bast->bast_number} berhasil diverifikasi. Dokumen BAST kini berstatus Sah & Selesai.");
    }

    /**
     * Generate and stream/download the official A4 PDF BAST document with embedded QR verification stamp.
     */
    public function downloadPdf(Request $request, BastHandover $bast): Response
    {
        $this->authorizeAccess($request->user(), $bast);

        $bast->load([
            'bloodRequest.requester',
            'bloodRequest.facility',
            'bloodUnit.facility',
            'crossmatchTest.tester',
            'facility',
            'staff',
            'confirmedByUser',
        ]);

        $qrDataUri = $this->bastService->generateVerificationQrDataUri($bast, 128);

        $pdf = Pdf::loadView('transfusion-handovers.bast.pdf', [
            'bast' => $bast,
            'qrDataUri' => $qrDataUri,
        ])->setPaper('a4', 'portrait');

        $filename = preg_replace('/[^A-Za-z0-9\-_]/', '_', $bast->bast_number).'.pdf';

        return $pdf->download($filename);
    }

    private function authorizeAccess(User $user, BastHandover $bast): void
    {
        $bast->loadMissing('bloodRequest');

        if ($user->isAdmin()) {
            return;
        }

        if ($user->isSeeker()) {
            if ($bast->bloodRequest && (int) $bast->bloodRequest->requester_id === (int) $user->id) {
                return;
            }
            abort(403, 'Anda hanya dapat mengakses BAST milik permohonan darah Anda sendiri.');
        }

        if (($user->isHospitalStaff() || $user->isUddStaff()) && $user->facility_id && (int) $bast->facility_id !== (int) $user->facility_id) {
            abort(403, 'Anda tidak memiliki izin mengakses BAST fasilitas kesehatan lain.');
        }
    }
}

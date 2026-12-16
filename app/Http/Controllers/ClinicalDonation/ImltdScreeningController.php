<?php

namespace App\Http\Controllers\ClinicalDonation;

use App\Enums\BloodDonationStatus;
use App\Enums\ImltdOutcome;
use App\Http\Controllers\Controller;
use App\Http\Requests\ClinicalDonation\StoreImltdScreeningRequest;
use App\Models\BloodDonation;
use App\Models\Facility;
use App\Models\ImltdScreening;
use App\Services\ClinicalDonation\ImltdScreeningService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ImltdScreeningController extends Controller
{
    public function __construct(
        private readonly ImltdScreeningService $screeningService
    ) {}

    /**
     * Display the UDD IMLTD laboratory work queue and finalized 4-parameter screening ledger.
     */
    public function index(Request $request): View
    {
        $staff = $request->user();
        $facility = $staff->facility_id ? Facility::find($staff->facility_id) : null;

        $outcomeFilter = (string) $request->query('outcome', 'all');
        $search = trim((string) $request->query('q', ''));

        $screeningsQuery = ImltdScreening::query()
            ->with(['bloodDonation.donor', 'facility', 'analyst'])
            ->latest('screened_at');

        if ($staff->isUddStaff() && $facility !== null) {
            $screeningsQuery->forFacility($facility->id);
        }

        if ($outcomeFilter !== 'all' && in_array($outcomeFilter, ImltdOutcome::values(), true)) {
            $screeningsQuery->where('outcome', $outcomeFilter);
        }

        if ($search !== '') {
            $screeningsQuery->where(function ($q) use ($search): void {
                $q->where('lab_ref_code', 'like', "%{$search}%")
                    ->orWhere('disposal_protocol_code', 'like', "%{$search}%")
                    ->orWhereHas('bloodDonation', fn ($dq) => $dq->where('bag_barcode', 'like', "%{$search}%")->orWhere('donation_code', 'like', "%{$search}%"));
            });
        }

        $screenings = $screeningsQuery->paginate(10)->withQueryString();

        // Pending blood donation bags awaiting IMLTD screening
        $queueQuery = BloodDonation::query()
            ->with(['donor', 'facility', 'phlebotomist'])
            ->awaitingImltd()
            ->whereNotExists(function ($sub): void {
                $sub->select(DB::raw(1))
                    ->from('imltd_screenings')
                    ->whereColumn('imltd_screenings.blood_donation_id', 'blood_donations.id');
            })
            ->latest('collected_at');

        if ($staff->isUddStaff() && $facility !== null) {
            $queueQuery->forFacility($facility->id);
        }

        $pendingQueue = $queueQuery->limit(15)->get();

        $summaryBase = ImltdScreening::query();
        if ($staff->isUddStaff() && $facility !== null) {
            $summaryBase->forFacility($facility->id);
        }

        $summary = [
            'pending_queue' => $pendingQueue->count(),
            'total_screened' => (clone $summaryBase)->count(),
            'cleared' => (clone $summaryBase)->cleared()->count(),
            'quarantined' => (clone $summaryBase)->quarantined()->count(),
        ];

        return view('clinical-donations.screenings.index', [
            'screenings' => $screenings,
            'pendingQueue' => $pendingQueue,
            'summary' => $summary,
            'facility' => $facility,
            'outcomes' => ImltdOutcome::cases(),
            'outcomeFilter' => $outcomeFilter,
            'search' => $search,
        ]);
    }

    /**
     * Show the 4-parameter IMLTD laboratory screening form for pending phlebotomy bags.
     */
    public function create(Request $request): View
    {
        $staff = $request->user();
        $facility = $staff->facility_id ? Facility::find($staff->facility_id) : null;

        $queueQuery = BloodDonation::query()
            ->with(['donor', 'facility', 'phlebotomist'])
            ->awaitingImltd()
            ->whereNotExists(function ($sub): void {
                $sub->select(DB::raw(1))
                    ->from('imltd_screenings')
                    ->whereColumn('imltd_screenings.blood_donation_id', 'blood_donations.id');
            })
            ->latest('collected_at');

        if ($staff->isUddStaff() && $facility !== null) {
            $queueQuery->forFacility($facility->id);
        }

        $pendingDonations = $queueQuery->limit(50)->get();

        $selectedDonation = null;
        if ($request->filled('donation_id')) {
            $selectedDonation = $pendingDonations->firstWhere('id', (int) $request->query('donation_id'));
        }

        return view('clinical-donations.screenings.create', [
            'pendingDonations' => $pendingDonations,
            'selectedDonation' => $selectedDonation,
            'facility' => $facility,
            'methodOptions' => ImltdScreening::methodOptions(),
            'resultOptions' => ImltdScreening::resultOptions(),
        ]);
    }

    /**
     * Record a 4-parameter IMLTD lab screening verdict enforcing zero-tolerance safety rules.
     */
    public function store(StoreImltdScreeningRequest $request): RedirectResponse
    {
        $staff = $request->user();
        $donation = BloodDonation::with('facility')
            ->findOrFail((int) $request->validated('blood_donation_id'));

        if ($staff->isUddStaff() && $staff->facility_id && $donation->facility_id !== $staff->facility_id) {
            abort(403, 'Anda hanya dapat menginput hasil Lab IMLTD untuk kantong darah milik fasilitas UDD Anda.');
        }

        $screening = $this->screeningService->recordScreening($donation, $staff, $request->validated());

        $flashType = $screening->isCleared() ? 'success' : 'warning';
        $flashMessage = $screening->isCleared()
            ? "Hasil Uji Lab IMLTD ({$screening->lab_ref_code}) untuk kantong {$donation->bag_barcode} dinyatakan NON-REAKTIF (LOLOS AMAN) dan siap diserap ke inventori kulkas stok."
            : "PERINGATAN ZERO-TOLERANCE: Kantong {$donation->bag_barcode} terdeteksi reaktif/grayzone ({$screening->lab_ref_code}) dan dikunci permanen untuk karantina & pemusnahan B3 ({$screening->disposal_protocol_code}).";

        return redirect()
            ->route('clinical.screenings.show', $screening)
            ->with($flashType, $flashMessage);
    }

    /**
     * Display the finalized IMLTD laboratory screening report & clearance / B3 disposal verdict.
     */
    public function show(Request $request, ImltdScreening $screening): View
    {
        $staff = $request->user();
        if ($staff->isUddStaff() && $staff->facility_id && $screening->facility_id !== $staff->facility_id) {
            abort(403, 'Anda tidak memiliki izin mengakses laporan Lab IMLTD fasilitas lain.');
        }

        $screening->load([
            'bloodDonation.donor',
            'bloodDonation.phlebotomist',
            'facility',
            'analyst',
        ]);

        return view('clinical-donations.screenings.show', [
            'screening' => $screening,
        ]);
    }
}

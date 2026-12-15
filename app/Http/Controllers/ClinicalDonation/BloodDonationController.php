<?php

namespace App\Http\Controllers\ClinicalDonation;

use App\Enums\BloodComponent;
use App\Enums\BloodDonationStatus;
use App\Enums\BloodType;
use App\Enums\Rhesus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ClinicalDonation\StoreBloodDonationRequest;
use App\Models\BloodDonation;
use App\Models\Facility;
use App\Models\PhysicalExamination;
use App\Services\ClinicalDonation\PhlebotomyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BloodDonationController extends Controller
{
    public function __construct(
        private readonly PhlebotomyService $phlebotomyService
    ) {}

    /**
     * Display the UDD phlebotomy queue (eligible exams awaiting collection) and recorded blood donations.
     */
    public function index(Request $request): View
    {
        $staff = $request->user();
        $facility = $staff->facility_id ? Facility::find($staff->facility_id) : null;

        $statusFilter = (string) $request->query('status', '');
        $componentFilter = (string) $request->query('component', '');
        $search = trim((string) $request->query('q', ''));

        $donationsQuery = BloodDonation::query()
            ->with(['donor', 'phlebotomist', 'facility', 'physicalExamination'])
            ->latest('collected_at');

        if ($staff->isUddStaff() && $facility !== null) {
            $donationsQuery->forFacility($facility->id);
        }

        if ($statusFilter !== '' && in_array($statusFilter, BloodDonationStatus::values(), true)) {
            $donationsQuery->where('status', $statusFilter);
        }

        if ($componentFilter !== '' && in_array($componentFilter, BloodComponent::values(), true)) {
            $donationsQuery->where('component_type', $componentFilter);
        }

        if ($search !== '') {
            $donationsQuery->where(function ($q) use ($search): void {
                $q->where('donation_code', 'like', "%{$search}%")
                    ->orWhere('bag_barcode', 'like', "%{$search}%")
                    ->orWhereHas('donor', fn ($dq) => $dq->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            });
        }

        $donations = $donationsQuery->paginate(10)->withQueryString();

        // Eligible physical examinations still awaiting phlebotomy
        $readyExamsQuery = PhysicalExamination::query()
            ->with(['donor', 'facility', 'booking', 'commitment'])
            ->eligible()
            ->whereNotExists(function ($sub): void {
                $sub->select(DB::raw(1))
                    ->from('blood_donations')
                    ->whereColumn('blood_donations.physical_examination_id', 'physical_examinations.id');
            })
            ->latest('examined_at');

        if ($staff->isUddStaff() && $facility !== null) {
            $readyExamsQuery->forFacility($facility->id);
        }

        $readyExaminations = $readyExamsQuery->limit(10)->get();

        // Facility-scoped KPI summary
        $summaryBase = BloodDonation::query();
        if ($staff->isUddStaff() && $facility !== null) {
            $summaryBase->forFacility($facility->id);
        }

        $summary = [
            'total_bags' => (clone $summaryBase)->count(),
            'awaiting_imltd' => (clone $summaryBase)->awaitingImltd()->count(),
            'cleared_imltd' => (clone $summaryBase)->cleared()->count(),
            'total_liters' => round(((int) (clone $summaryBase)->sum('volume_ml')) / 1000, 2),
            'ready_queue' => $readyExaminations->count(),
        ];

        return view('clinical-donations.donations.index', [
            'donations' => $donations,
            'readyExaminations' => $readyExaminations,
            'summary' => $summary,
            'facility' => $facility,
            'statusFilter' => $statusFilter,
            'componentFilter' => $componentFilter,
            'search' => $search,
            'statuses' => BloodDonationStatus::cases(),
            'components' => BloodComponent::cases(),
        ]);
    }

    /**
     * Show the phlebotomy & physical blood bag barcode recording form.
     */
    public function create(Request $request): View
    {
        $staff = $request->user();
        $facility = $staff->facility_id ? Facility::find($staff->facility_id) : null;

        $readyExamsQuery = PhysicalExamination::query()
            ->with(['donor.region', 'facility', 'booking', 'commitment'])
            ->eligible()
            ->whereNotExists(function ($sub): void {
                $sub->select(DB::raw(1))
                    ->from('blood_donations')
                    ->whereColumn('blood_donations.physical_examination_id', 'physical_examinations.id');
            })
            ->latest('examined_at');

        if ($staff->isUddStaff() && $facility !== null) {
            $readyExamsQuery->forFacility($facility->id);
        }

        $readyExaminations = $readyExamsQuery->limit(50)->get();

        $selectedExam = null;
        if ($request->filled('examination_id')) {
            $selectedExam = $readyExaminations->firstWhere('id', (int) $request->query('examination_id'));

            if (! $selectedExam) {
                $candidate = PhysicalExamination::with(['donor.region', 'facility', 'booking', 'commitment'])
                    ->find((int) $request->query('examination_id'));

                if (
                    $candidate
                    && $candidate->isEligible()
                    && ! $candidate->hasPhlebotomyRecord()
                    && (! $staff->isUddStaff() || $facility === null || $candidate->facility_id === $facility->id)
                ) {
                    $selectedExam = $candidate;
                    $readyExaminations->prepend($candidate);
                }
            }
        }

        return view('clinical-donations.donations.create', [
            'readyExaminations' => $readyExaminations,
            'selectedExam' => $selectedExam,
            'facility' => $facility,
            'suggestedBarcode' => BloodDonation::generateUniqueBagBarcode(),
            'components' => BloodComponent::cases(),
            'bagTypeOptions' => BloodDonation::bagTypeOptions(),
            'reactionOptions' => BloodDonation::reactionOptions(),
            'bloodTypes' => BloodType::cases(),
            'rhesusOptions' => Rhesus::cases(),
        ]);
    }

    /**
     * Persist a phlebotomy record, synchronize donor cooldown, and close linked booking/pledge.
     */
    public function store(StoreBloodDonationRequest $request): RedirectResponse
    {
        $staff = $request->user();
        $examination = PhysicalExamination::with(['donor', 'facility', 'booking', 'commitment'])
            ->findOrFail((int) $request->validated('physical_examination_id'));

        if ($staff->isUddStaff() && $staff->facility_id && $examination->facility_id !== $staff->facility_id) {
            abort(403, 'Anda hanya dapat mencatat flebotomi untuk pemeriksaan fisik di fasilitas UDD Anda.');
        }

        $donation = $this->phlebotomyService->recordPhlebotomy(
            $examination,
            $staff,
            $request->validated()
        );

        return redirect()
            ->route('clinical.donations.show', $donation)
            ->with(
                'success',
                "Flebotomi selesai dicatat dengan barcode kantong {$donation->bag_barcode} ({$donation->volume_ml} ml {$donation->component_type->value}). Status kantong kini menunggu uji saring Lab IMLTD."
            );
    }

    /**
     * Show detailed phlebotomy certificate, physical bag barcode label, and lab handoff actions.
     */
    public function show(Request $request, BloodDonation $donation): View
    {
        $staff = $request->user();
        if ($staff->isUddStaff() && $staff->facility_id && $donation->facility_id !== $staff->facility_id) {
            abort(403, 'Anda tidak memiliki izin mengakses rekam flebotomi fasilitas lain.');
        }

        $donation->load([
            'donor.region',
            'phlebotomist',
            'facility',
            'physicalExamination.examiner',
            'physicalExamination.booking',
            'physicalExamination.commitment',
        ]);

        return view('clinical-donations.donations.show', [
            'donation' => $donation,
            'barcodeSvg' => $this->phlebotomyService->renderBagBarcodeSvg($donation->bag_barcode),
        ]);
    }
}

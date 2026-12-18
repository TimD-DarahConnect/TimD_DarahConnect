<?php

namespace App\Http\Controllers\ClinicalDonation;

use App\Enums\BloodComponent;
use App\Enums\BloodDonationStatus;
use App\Enums\BloodType;
use App\Enums\Rhesus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ClinicalDonation\StoreBloodDonationRequest;
use App\Models\BloodDonation;
use App\Models\PhysicalExamination;
use App\Services\ClinicalDonation\PhlebotomyService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $facilityId = $staff->isUddStaff() ? $staff->facility_id : null;

        $statusFilter = (string) $request->query('status', '');
        $componentFilter = (string) $request->query('component', '');
        $search = trim((string) $request->query('q', ''));

        $summaryBase = BloodDonation::query()
            ->when($facilityId, fn (Builder $query) => $query->forFacility($facilityId));

        $donationsQuery = (clone $summaryBase)
            ->with(['donor', 'phlebotomist', 'facility', 'physicalExamination'])
            ->latest('collected_at');

        if (BloodDonationStatus::tryFrom($statusFilter)) {
            $donationsQuery->where('status', $statusFilter);
        }

        if (BloodComponent::tryFrom($componentFilter)) {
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

        $readyExaminations = $this->readyExaminations($facilityId)->limit(10)->get();

        $summary = [
            'total_bags' => $summaryBase->count(),
            'awaiting_imltd' => (clone $summaryBase)->awaitingImltd()->count(),
            'cleared_imltd' => (clone $summaryBase)->cleared()->count(),
            'total_liters' => round(((int) $summaryBase->sum('volume_ml')) / 1000, 2),
            'ready_queue' => $readyExaminations->count(),
        ];

        return view('clinical-donations.donations.index', [
            'donations' => $donations,
            'readyExaminations' => $readyExaminations,
            'summary' => $summary,
            'facility' => $staff->facility,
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
        $facilityId = $staff->isUddStaff() ? $staff->facility_id : null;

        $query = $this->readyExaminations($facilityId)->with('donor.region');
        $readyExaminations = (clone $query)->limit(50)->get();

        $selectedExam = null;
        if ($request->filled('examination_id')) {
            $examId = (int) $request->query('examination_id');
            $selectedExam = $readyExaminations->find($examId);

            if (! $selectedExam) {
                $selectedExam = $query->find($examId);

                if ($selectedExam) {
                    $readyExaminations->prepend($selectedExam);
                }
            }
        }

        return view('clinical-donations.donations.create', [
            'readyExaminations' => $readyExaminations,
            'selectedExam' => $selectedExam,
            'facility' => $staff->facility,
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

    private function readyExaminations(?int $facilityId): Builder
    {
        return PhysicalExamination::query()
            ->with(['donor', 'facility', 'booking', 'commitment'])
            ->eligible()
            ->doesntHave('bloodDonation')
            ->when($facilityId, fn (Builder $query) => $query->forFacility($facilityId))
            ->latest('examined_at');
    }
}

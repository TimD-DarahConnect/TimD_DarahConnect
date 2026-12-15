<?php

namespace App\Http\Controllers\BloodInventory;

use App\Enums\BloodUnitStatus;
use App\Enums\InventoryMutationType;
use App\Http\Controllers\Controller;
use App\Http\Requests\BloodInventory\StoreInventoryMutationRequest;
use App\Models\BloodUnit;
use App\Models\Facility;
use App\Models\InventoryMutation;
use App\Services\BloodInventory\InventoryMutationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryMutationController extends Controller
{
    public function __construct(
        private readonly InventoryMutationService $mutationService
    ) {}

    /**
     * Display the immutable stock mutation audit ledger and book-to-physical reconciliation counts.
     */
    public function index(Request $request): View
    {
        $staff = $request->user();
        $facility = $staff->facility_id ? Facility::find($staff->facility_id) : null;
        $facilityId = $staff->isUddStaff() ? $facility?->id : null;

        $typeFilter = (string) $request->query('type', 'all');
        $search = trim((string) $request->query('q', ''));

        $mutationsQuery = InventoryMutation::query()
            ->with(['bloodUnit', 'facility', 'performer', 'destinationFacility'])
            ->latest('mutated_at')
            ->latest('id');

        if ($facilityId !== null) {
            $mutationsQuery->forFacility($facilityId);
        }

        if ($typeFilter !== 'all' && in_array($typeFilter, InventoryMutationType::values(), true)) {
            $mutationsQuery->where('mutation_type', $typeFilter);
        }

        if ($search !== '') {
            $mutationsQuery->where(function ($q) use ($search): void {
                $q->where('mutation_code', 'like', "%{$search}%")
                    ->orWhere('reference_code', 'like', "%{$search}%")
                    ->orWhere('recipient_name', 'like', "%{$search}%")
                    ->orWhereHas('bloodUnit', fn ($uq) => $uq->where('bag_barcode', 'like', "%{$search}%"));
            });
        }

        $mutations = $mutationsQuery->paginate(12)->withQueryString();
        $summary = $this->mutationService->buildSummary($facilityId);

        return view('blood-inventory.mutations.index', [
            'mutations' => $mutations,
            'summary' => $summary,
            'facility' => $facility,
            'mutationTypes' => InventoryMutationType::cases(),
            'typeFilter' => $typeFilter,
            'search' => $search,
        ]);
    }

    /**
     * Show the atomic blood bag outflow / status mutation form (FEFO-ordered selectable bags).
     */
    public function create(Request $request): View
    {
        $staff = $request->user();
        $facility = $staff->facility_id ? Facility::find($staff->facility_id) : null;

        $unitsQuery = BloodUnit::query()
            ->with('facility')
            ->whereIn('status', [
                BloodUnitStatus::AVAILABLE->value,
                BloodUnitStatus::RESERVED->value,
                BloodUnitStatus::EXPIRED->value,
            ])
            ->orderByFefo();

        if ($staff->isUddStaff() && $facility !== null) {
            $unitsQuery->forFacility($facility->id);
        }

        $mutableUnits = $unitsQuery->limit(100)->get();

        $selectedUnit = null;
        if ($request->filled('unit_id')) {
            $selectedUnit = $mutableUnits->firstWhere('id', (int) $request->query('unit_id'));
        }

        $facilities = Facility::query()
            ->when($facility !== null, fn ($q) => $q->where('id', '!=', $facility->id))
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        return view('blood-inventory.mutations.create', [
            'mutableUnits' => $mutableUnits,
            'selectedUnit' => $selectedUnit,
            'facility' => $facility,
            'facilities' => $facilities,
            'mutationTypes' => InventoryMutationType::manualCases(),
        ]);
    }

    /**
     * Atomically lock and mutate a blood unit status and record an immutable audit ledger entry.
     */
    public function store(StoreInventoryMutationRequest $request): RedirectResponse
    {
        $mutation = $this->mutationService->recordMutation(
            (int) $request->validated('blood_unit_id'),
            $request->user(),
            $request->validated()
        );

        $mutation->load('bloodUnit');

        return redirect()
            ->route('inventory.mutations.show', $mutation)
            ->with(
                'success',
                "Mutasi {$mutation->mutation_code} berhasil dicatat secara atomik. Status kantong {$mutation->bloodUnit?->bag_barcode} diperbarui dari {$mutation->previous_status->label()} menjadi {$mutation->new_status->label()}."
            );
    }

    /**
     * Display the immutable mutation audit receipt for a specific stock movement.
     */
    public function show(Request $request, InventoryMutation $mutation): View
    {
        $staff = $request->user();
        if ($staff->isUddStaff() && $staff->facility_id && $mutation->facility_id !== $staff->facility_id) {
            abort(403, 'Anda tidak memiliki izin mengakses buku mutasi fasilitas lain.');
        }

        $mutation->load(['bloodUnit.facility', 'facility', 'performer', 'destinationFacility']);

        return view('blood-inventory.mutations.show', [
            'mutation' => $mutation,
        ]);
    }
}

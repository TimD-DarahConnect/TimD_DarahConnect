<?php

namespace App\Http\Controllers\BloodInventory;

use App\Enums\BloodComponent;
use App\Enums\BloodType;
use App\Enums\BloodUnitStatus;
use App\Enums\Rhesus;
use App\Http\Controllers\Controller;
use App\Http\Requests\BloodInventory\StoreBloodUnitRequest;
use App\Models\BloodUnit;
use App\Models\Facility;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BloodInventoryController extends Controller
{
    /**
     * Display UDD cold-chain blood inventory organized by FEFO expiry and component breakdown.
     */
    public function index(Request $request): View
    {
        $staff = $request->user();
        $facility = $this->resolveStaffFacility($staff);

        $componentFilter = (string) $request->query('component', 'all');
        $bloodGroupFilter = (string) $request->query('blood_group', 'all');
        $statusFilter = (string) $request->query('status', BloodUnitStatus::AVAILABLE->value);
        $search = trim((string) $request->query('q', ''));

        $baseQuery = BloodUnit::query();
        if ($staff->isUddStaff() && $facility !== null) {
            $baseQuery->forFacility($facility->id);
        }

        $unitsQuery = (clone $baseQuery)
            ->with(['facility', 'recorder'])
            ->orderByFefo();

        if ($componentFilter !== 'all' && in_array($componentFilter, BloodComponent::values(), true)) {
            $unitsQuery->where('component_type', $componentFilter);
        }

        if ($bloodGroupFilter !== 'all' && preg_match('/^(A|B|AB|O)([\+\-])$/', $bloodGroupFilter, $matches)) {
            $unitsQuery->where('blood_type', $matches[1])->where('rhesus', $matches[2]);
        }

        if ($statusFilter !== 'all' && in_array($statusFilter, BloodUnitStatus::values(), true)) {
            $unitsQuery->where('status', $statusFilter);
        }

        if ($search !== '') {
            $unitsQuery->where(function ($q) use ($search): void {
                $q->where('bag_barcode', 'like', "%{$search}%")
                    ->orWhere('storage_unit_code', 'like', "%{$search}%")
                    ->orWhere('imltd_lab_ref', 'like', "%{$search}%");
            });
        }

        $units = $unitsQuery->paginate(12)->withQueryString();

        $componentCounts = [];
        foreach (BloodComponent::cases() as $comp) {
            $componentCounts[$comp->value] = (clone $baseQuery)
                ->available()
                ->where('component_type', $comp->value)
                ->count();
        }

        $summary = [
            'available_total' => (clone $baseQuery)->available()->count(),
            'near_expiry' => (clone $baseQuery)->expiringSoon()->count(),
            'reserved' => (clone $baseQuery)->where('status', BloodUnitStatus::RESERVED->value)->count(),
            'dispensed' => (clone $baseQuery)->where('status', BloodUnitStatus::DISPENSED->value)->count(),
        ];

        $bloodGroups = [];
        foreach (BloodType::cases() as $bt) {
            foreach (Rhesus::cases() as $rh) {
                $bloodGroups[] = $bt->value.$rh->value;
            }
        }

        return view('blood-inventory.units.index', [
            'facility' => $facility,
            'units' => $units,
            'components' => BloodComponent::cases(),
            'statuses' => BloodUnitStatus::cases(),
            'bloodGroups' => $bloodGroups,
            'componentCounts' => $componentCounts,
            'summary' => $summary,
            'filters' => [
                'component' => $componentFilter,
                'blood_group' => $bloodGroupFilter,
                'status' => $statusFilter,
                'q' => $search,
            ],
        ]);
    }

    /**
     * Show the form to register a lab-cleared blood bag into cold-chain storage.
     */
    public function create(Request $request): View
    {
        $staff = $request->user();
        $facility = $this->resolveStaffFacility($staff);

        $componentMeta = [];
        foreach (BloodComponent::cases() as $comp) {
            $componentMeta[$comp->value] = [
                'label' => $comp->label(),
                'shelf_life_days' => $comp->shelfLifeDays(),
                'temp_min' => $comp->storageTempMin(),
                'temp_max' => $comp->storageTempMax(),
                'temp_label' => $comp->storageTempLabel(),
                'default_temp' => match ($comp) {
                    BloodComponent::PRC, BloodComponent::WB => 4.0,
                    BloodComponent::TC => 22.0,
                    BloodComponent::FFP => -24.0,
                },
                'default_volume' => match ($comp) {
                    BloodComponent::WB => 350,
                    BloodComponent::PRC => 250,
                    BloodComponent::TC => 50,
                    BloodComponent::FFP => 200,
                },
            ];
        }

        return view('blood-inventory.units.create', [
            'facility' => $facility,
            'bloodTypes' => BloodType::cases(),
            'rhesusTypes' => Rhesus::cases(),
            'components' => BloodComponent::cases(),
            'componentMeta' => $componentMeta,
            'suggestedBarcode' => BloodUnit::generateUniqueBarcode(),
        ]);
    }

    /**
     * Atomically register a lab-cleared blood bag into UDD cold-chain refrigerator inventory.
     */
    public function store(StoreBloodUnitRequest $request): RedirectResponse
    {
        $staff = $request->user();
        $facility = $this->resolveStaffFacility($staff);

        if ($facility === null) {
            return back()->with('error', 'Akun petugas belum terhubung ke fasilitas UDD aktif.');
        }

        $validated = $request->validated();
        $component = BloodComponent::from($validated['component_type']);
        $collectionDate = Carbon::parse($validated['collection_date']);
        $expiresAt = ! empty($validated['expires_at'])
            ? Carbon::parse($validated['expires_at'])
            : $collectionDate->copy()->addDays($component->shelfLifeDays());

        $initialStatus = $expiresAt->lt(today())
            ? BloodUnitStatus::EXPIRED->value
            : BloodUnitStatus::AVAILABLE->value;

        /** @var BloodUnit $unit */
        $unit = DB::transaction(function () use ($facility, $staff, $validated, $collectionDate, $expiresAt, $initialStatus): BloodUnit {
            return BloodUnit::create([
                'bag_barcode' => $validated['bag_barcode'],
                'facility_id' => $facility->id,
                'recorded_by' => $staff->id,
                'blood_donation_id' => $validated['blood_donation_id'] ?? null,
                'blood_type' => $validated['blood_type'],
                'rhesus' => $validated['rhesus'],
                'component_type' => $validated['component_type'],
                'volume_ml' => (int) $validated['volume_ml'],
                'collection_date' => $collectionDate->toDateString(),
                'expires_at' => $expiresAt->toDateString(),
                'storage_unit_code' => $validated['storage_unit_code'],
                'storage_temperature_c' => round((float) $validated['storage_temperature_c'], 1),
                'imltd_lab_ref' => $validated['imltd_lab_ref'],
                'status' => $initialStatus,
                'notes' => $validated['notes'] ?? null,
                'stored_at' => now(),
            ]);
        });

        return redirect()
            ->route('inventory.units.show', $unit)
            ->with(
                'success',
                "Kantong {$unit->bag_barcode} ({$unit->blood_group_label} {$unit->component_type->value}, {$unit->volume_ml} ml) berhasil dicatat ke {$unit->storage_unit_code} dengan tanggal kedaluwarsa {$unit->expires_at->translatedFormat('d M Y')}."
            );
    }

    /**
     * Display cold-chain passport details of a single stored blood bag.
     */
    public function show(Request $request, BloodUnit $unit): View
    {
        $staff = $request->user();
        if ($staff->isUddStaff() && $staff->facility_id && (int) $unit->facility_id !== (int) $staff->facility_id) {
            abort(403, 'Anda tidak berwenang mengakses inventori kantong darah milik fasilitas UDD lain.');
        }

        $unit->load(['facility.region', 'recorder']);

        return view('blood-inventory.units.show', [
            'unit' => $unit,
        ]);
    }

    private function resolveStaffFacility(User $staff): ?Facility
    {
        if ($staff->facility_id) {
            return Facility::find($staff->facility_id);
        }

        return Facility::active()->udd()->orderBy('id')->first();
    }
}

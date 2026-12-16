<?php

namespace App\Http\Controllers\BloodInventory;

use App\Enums\BloodComponent;
use App\Enums\BloodType;
use App\Enums\Rhesus;
use App\Http\Controllers\Controller;
use App\Http\Requests\BloodInventory\IntakeClearedDonationRequest;
use App\Http\Requests\BloodInventory\UpdateInventoryThresholdRequest;
use App\Models\Facility;
use App\Services\BloodInventory\MinimumStockAlertService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockAlertController extends Controller
{
    public function __construct(
        private readonly MinimumStockAlertService $alertService
    ) {}

    /**
     * Display the real-time 8x4 minimum stock alert matrix, near-expiry watchlist,
     * threshold configuration panel, and IMLTD-cleared fast-intake queue.
     */
    public function index(Request $request): View
    {
        $staff = $request->user();
        $facility = $staff->facility_id ? Facility::find($staff->facility_id) : null;
        $facilityId = $staff->isUddStaff() ? $facility?->id : ($request->filled('facility_id') ? (int) $request->query('facility_id') : null);

        $dashboard = $this->alertService->buildAlertDashboard($facilityId);
        $uddFacilities = Facility::udd()->orderBy('name')->get();

        return view('blood-inventory.alerts.index', [
            'dashboard' => $dashboard,
            'facility' => $facility ?? ($facilityId ? Facility::find($facilityId) : $uddFacilities->first()),
            'uddFacilities' => $uddFacilities,
            'selectedFacilityId' => $facilityId,
            'components' => BloodComponent::cases(),
            'bloodTypes' => BloodType::cases(),
            'rhesusOptions' => Rhesus::cases(),
        ]);
    }

    /**
     * Save or update a facility's minimum safe stock threshold for a blood group and component.
     */
    public function updateThreshold(UpdateInventoryThresholdRequest $request): RedirectResponse
    {
        $staff = $request->user();
        $facilityId = $staff->isUddStaff() && $staff->facility_id
            ? (int) $staff->facility_id
            : (int) ($request->validated('facility_id') ?? Facility::udd()->value('id'));

        if ($facilityId <= 0) {
            return back()->with('error', 'Fasilitas UDD tujuan konfigurasi ambang batas tidak ditemukan.');
        }

        $threshold = $this->alertService->updateThreshold($facilityId, $staff, $request->validated());

        return redirect()
            ->route('inventory.alerts.index')
            ->with(
                'success',
                "Ambang batas aman stok {$threshold->blood_type->value}{$threshold->rhesus->value} ({$threshold->component_type->value}) diperbarui: Kritis < {$threshold->minimum_safe_bags} kantong, Waspada ≤ {$threshold->warning_buffer_bags} kantong."
            );
    }

    /**
     * Absorb an IMLTD-cleared phlebotomy donation directly into cold-chain blood_units inventory.
     */
    public function intakeCleared(IntakeClearedDonationRequest $request): RedirectResponse
    {
        $unit = $this->alertService->intakeClearedDonation(
            (int) $request->validated('blood_donation_id'),
            $request->user(),
            $request->validated()
        );

        return redirect()
            ->route('inventory.units.show', $unit)
            ->with(
                'success',
                "Kantong lolos Lab IMLTD {$unit->bag_barcode} ({$unit->blood_group_label} {$unit->component_type->value}) berhasil diserap ke {$unit->storage_unit_code} (Exp. {$unit->expires_at->translatedFormat('d M Y')})."
            );
    }
}

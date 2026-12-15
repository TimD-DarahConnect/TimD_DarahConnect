<?php

namespace App\Http\Controllers\InterFacilityTransfer;

use App\Enums\BloodComponent;
use App\Enums\BloodType;
use App\Enums\Rhesus;
use App\Enums\TransferRequestStatus;
use App\Enums\UrgencyLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\InterFacilityTransfer\CancelTransferRequestRequest;
use App\Http\Requests\InterFacilityTransfer\StoreTransferRequestRequest;
use App\Models\BloodTransferRequest;
use App\Models\BloodUnit;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class BloodTransferRequestController extends Controller
{
    /**
     * Display inter-facility blood transfer (SPD) dashboard scoped to BDRS hospital or UDD PMI staff.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $facility = $user->facility_id ? Facility::find($user->facility_id) : null;
        $statusFilter = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('q', ''));

        $baseQuery = BloodTransferRequest::query();
        if ($user->isHospitalStaff() && $facility !== null) {
            $baseQuery->forRequestingFacility($facility->id);
        } elseif ($user->isUddStaff() && $facility !== null) {
            $baseQuery->forTargetUdd($facility->id);
        }

        $listQuery = (clone $baseQuery)
            ->with(['requestingFacility.region', 'targetUddFacility.region', 'requester', 'items'])
            ->latest('submitted_at')
            ->latest('id');

        if ($statusFilter !== 'all' && in_array($statusFilter, TransferRequestStatus::values(), true)) {
            $listQuery->where('status', $statusFilter);
        }

        if ($search !== '') {
            $listQuery->where(function ($q) use ($search): void {
                $q->where('spd_number', 'like', "%{$search}%")
                    ->orWhere('clinical_purpose', 'like', "%{$search}%")
                    ->orWhereHas('requestingFacility', fn ($fq) => $fq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('targetUddFacility', fn ($fq) => $fq->where('name', 'like', "%{$search}%"));
            });
        }

        $transfers = $listQuery->paginate(10)->withQueryString();

        $summary = [
            'total' => (clone $baseQuery)->count(),
            'submitted' => (clone $baseQuery)->where('status', TransferRequestStatus::SUBMITTED->value)->count(),
            'in_transit' => (clone $baseQuery)->where('status', TransferRequestStatus::IN_TRANSIT->value)->count(),
            'received' => (clone $baseQuery)->where('status', TransferRequestStatus::RECEIVED->value)->count(),
        ];

        return view('inter-facility-transfers.index', [
            'facility' => $facility,
            'transfers' => $transfers,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'summary' => $summary,
            'canCreateSpd' => $user->isHospitalStaff() || $user->isAdmin(),
        ]);
    }

    /**
     * Show the formal Surat Permintaan Darah (SPD) transfer form for BDRS hospital staff.
     */
    public function create(Request $request): View
    {
        $user = $request->user();
        $hospitalFacility = $this->resolveHospitalFacility($user);

        $uddFacilities = Facility::query()
            ->with('region')
            ->active()
            ->udd()
            ->orderBy('name')
            ->get();

        // Provide read-only available stock summary per UDD if inventory table exists
        $uddStockSummary = [];
        if (Schema::hasTable('blood_units')) {
            $uddStockSummary = BloodUnit::query()
                ->available()
                ->selectRaw('facility_id, COUNT(*) as available_bags')
                ->groupBy('facility_id')
                ->pluck('available_bags', 'facility_id')
                ->map(fn ($v) => (int) $v)
                ->all();
        }

        return view('inter-facility-transfers.create', [
            'hospitalFacility' => $hospitalFacility,
            'uddFacilities' => $uddFacilities,
            'uddStockSummary' => $uddStockSummary,
            'bloodTypes' => BloodType::cases(),
            'rhesusTypes' => Rhesus::cases(),
            'components' => BloodComponent::cases(),
            'urgencyLevels' => UrgencyLevel::cases(),
        ]);
    }

    /**
     * Atomically create a new Surat Permintaan Darah (SPD) with its component line items.
     */
    public function store(StoreTransferRequestRequest $request): RedirectResponse
    {
        $user = $request->user();
        $hospitalFacility = $this->resolveHospitalFacility($user);

        if ($hospitalFacility === null) {
            return back()->with('error', 'Akun petugas BDRS belum terhubung ke fasilitas Rumah Sakit aktif.');
        }

        $validated = $request->validated();

        /** @var BloodTransferRequest $transfer */
        $transfer = DB::transaction(function () use ($hospitalFacility, $user, $validated): BloodTransferRequest {
            $spd = BloodTransferRequest::create([
                'requesting_facility_id' => $hospitalFacility->id,
                'target_udd_facility_id' => (int) $validated['target_udd_facility_id'],
                'requested_by' => $user->id,
                'urgency_level' => $validated['urgency_level'],
                'needed_at' => $validated['needed_at'],
                'clinical_purpose' => $validated['clinical_purpose'],
                'request_notes' => $validated['request_notes'] ?? null,
                'status' => TransferRequestStatus::SUBMITTED->value,
                'submitted_at' => now(),
            ]);

            foreach ($validated['items'] as $item) {
                $spd->items()->create([
                    'blood_type' => $item['blood_type'],
                    'rhesus' => $item['rhesus'],
                    'component_type' => $item['component_type'],
                    'quantity_requested' => (int) $item['quantity_requested'],
                    'item_notes' => ! empty($item['item_notes']) ? trim((string) $item['item_notes']) : null,
                ]);
            }

            return $spd->load('items', 'targetUddFacility');
        });

        return redirect()
            ->route('transfers.show', $transfer)
            ->with(
                'success',
                "Surat Permintaan Darah ({$transfer->spd_number}) sebanyak {$transfer->total_bags_requested} kantong telah resmi dikirim ke {$transfer->targetUddFacility?->name}."
            );
    }

    /**
     * Display formal SPD transfer document, line items, and cold-chain lifecycle status.
     */
    public function show(Request $request, BloodTransferRequest $transfer): View
    {
        $user = $request->user();

        if ($user->isHospitalStaff() && $user->facility_id && (int) $transfer->requesting_facility_id !== (int) $user->facility_id) {
            abort(403, 'Anda hanya dapat mengakses Surat Permintaan Darah milik rumah sakit Anda sendiri.');
        }

        if ($user->isUddStaff() && $user->facility_id && (int) $transfer->target_udd_facility_id !== (int) $user->facility_id) {
            abort(403, 'Surat Permintaan Darah ini ditujukan kepada fasilitas UDD PMI lain.');
        }

        $transfer->load([
            'requestingFacility.region',
            'targetUddFacility.region',
            'requester',
            'authorizer',
            'receiver',
            'items',
        ]);

        return view('inter-facility-transfers.show', [
            'transfer' => $transfer,
            'canCancel' => ($user->isHospitalStaff() || $user->isAdmin()) && $transfer->canBeCancelledByBdrs(),
            'canDispatch' => ($user->isUddStaff() || $user->isAdmin()) && $transfer->canBeDispatchedByUdd(),
            'canReceive' => ($user->isHospitalStaff() || $user->isAdmin()) && $transfer->canBeReceivedByBdrs(),
        ]);
    }

    /**
     * Atomically cancel a submitted SPD transfer request before UDD processes/dispatches it.
     */
    public function cancel(CancelTransferRequestRequest $request, BloodTransferRequest $transfer): RedirectResponse
    {
        $reason = (string) $request->validated('cancellation_reason');

        $cancelled = DB::transaction(function () use ($transfer, $reason): bool {
            /** @var BloodTransferRequest $locked */
            $locked = BloodTransferRequest::query()
                ->whereKey($transfer->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->canBeCancelledByBdrs()) {
                return false;
            }

            $locked->update([
                'status' => TransferRequestStatus::CANCELLED->value,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);

            return true;
        });

        if (! $cancelled) {
            return redirect()
                ->route('transfers.show', $transfer)
                ->with('warning', "SPD {$transfer->spd_number} sudah diproses atau tidak aktif sehingga tidak dapat dibatalkan oleh BDRS.");
        }

        return redirect()
            ->route('transfers.show', $transfer)
            ->with('success', "Surat Permintaan Darah ({$transfer->spd_number}) telah resmi dibatalkan sebelum diproses oleh UDD.");
    }

    private function resolveHospitalFacility(User $user): ?Facility
    {
        if ($user->facility_id) {
            $assigned = Facility::find($user->facility_id);
            if ($assigned !== null && $assigned->type === Facility::TYPE_HOSPITAL) {
                return $assigned;
            }
        }

        return Facility::active()->hospitals()->orderBy('id')->first();
    }
}

<?php

namespace App\Http\Controllers\TransfusionHandover;

use App\Enums\BloodRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\BloodRequest;
use App\Models\Facility;
use App\Models\User;
use App\Services\TransfusionHandover\RequestFulfillmentSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RequestFulfillmentController extends Controller
{
    public function __construct(
        private readonly RequestFulfillmentSyncService $syncService
    ) {}

    /**
     * Display the fulfillment progress & automatic request lifecycle closure dashboard.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $isStaff = $user->isHospitalStaff() || $user->isUddStaff() || $user->isAdmin();
        $facility = $user->facility_id ? Facility::find($user->facility_id) : null;

        $statusFilter = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('q', ''));

        $baseQuery = BloodRequest::query()
            ->whereIn('status', [
                BloodRequestStatus::ACTIVE->value,
                BloodRequestStatus::FULFILLED->value,
                BloodRequestStatus::EXPIRED->value,
            ]);

        if ($user->isSeeker()) {
            $baseQuery->where('requester_id', $user->id);
        } elseif ($user->isHospitalStaff() && $facility !== null) {
            $baseQuery->where(function ($q) use ($facility): void {
                $q->where('facility_id', $facility->id)
                    ->orWhereExists(function ($sub) use ($facility): void {
                        $sub->selectRaw('1')
                            ->from('bast_handovers')
                            ->whereColumn('bast_handovers.blood_request_id', 'blood_requests.id')
                            ->where('bast_handovers.facility_id', $facility->id);
                    })
                    ->orWhereExists(function ($sub) use ($facility): void {
                        $sub->selectRaw('1')
                            ->from('crossmatch_tests')
                            ->whereColumn('crossmatch_tests.blood_request_id', 'blood_requests.id')
                            ->where('crossmatch_tests.facility_id', $facility->id);
                    });
            });
        }

        $listQuery = (clone $baseQuery)
            ->with(['facility', 'requester'])
            ->latest('updated_at');

        if ($statusFilter !== 'all' && in_array($statusFilter, [
            BloodRequestStatus::ACTIVE->value,
            BloodRequestStatus::FULFILLED->value,
            BloodRequestStatus::EXPIRED->value,
        ], true)) {
            $listQuery->where('status', $statusFilter);
        }

        if ($search !== '') {
            $listQuery->where(function ($q) use ($search): void {
                $q->where('request_code', 'like', "%{$search}%")
                    ->orWhere('patient_name', 'like', "%{$search}%");
            });
        }

        $requests = $listQuery->paginate(10)->withQueryString();

        // Build per-row fulfillment timeline summaries
        $timelines = [];
        foreach ($requests as $req) {
            $timelines[$req->id] = $this->syncService->buildFulfillmentTimeline($req);
        }

        $allForKpi = (clone $baseQuery)->get(['id', 'status', 'bags_needed', 'bags_fulfilled']);
        $summary = [
            'active' => $allForKpi->where('status', BloodRequestStatus::ACTIVE)->count(),
            'partial' => $allForKpi->filter(
                fn (BloodRequest $r): bool => $r->status === BloodRequestStatus::ACTIVE && $r->bags_fulfilled > 0 && $r->bags_fulfilled < $r->bags_needed
            )->count(),
            'fulfilled' => $allForKpi->where('status', BloodRequestStatus::FULFILLED)->count(),
            'expired' => $allForKpi->where('status', BloodRequestStatus::EXPIRED)->count(),
        ];

        return view('transfusion-handovers.fulfillment.index', [
            'requests' => $requests,
            'timelines' => $timelines,
            'summary' => $summary,
            'facility' => $facility,
            'isStaff' => $isStaff,
            'statusFilter' => $statusFilter,
            'search' => $search,
        ]);
    }

    /**
     * Display the detailed fulfillment & lifecycle closure timeline for a specific blood request.
     */
    public function show(Request $request, BloodRequest $bloodRequest): View
    {
        $this->authorizeAccess($request->user(), $bloodRequest);

        $timeline = $this->syncService->buildFulfillmentTimeline($bloodRequest);

        return view('transfusion-handovers.fulfillment.show', [
            'bloodRequest' => $bloodRequest,
            'timeline' => $timeline,
            'isStaff' => ! $request->user()->isSeeker(),
        ]);
    }

    /**
     * Trigger synchronization & auto-close evaluation on a single blood request.
     */
    public function syncSingle(Request $request, BloodRequest $bloodRequest): RedirectResponse
    {
        $this->authorizeAccess($request->user(), $bloodRequest);

        $result = $this->syncService->syncRequestFulfillment($bloodRequest);

        $message = match ($result['auto_closed']) {
            'fulfilled' => "Permohonan {$result['request_code']} kini TERPENUHI PENUH ({$result['new_fulfilled']}/{$result['bags_needed']} kantong) dan ditutup otomatis ke status Kebutuhan Terpenuhi.",
            'expired' => "Permohonan {$result['request_code']} melewati batas masa aktif dan ditutup otomatis ke status Masa Aktif Berakhir.",
            default => "Sinkronisasi {$result['request_code']} selesai: {$result['new_fulfilled']}/{$result['bags_needed']} kantong terpenuhi.",
        };

        return redirect()
            ->route('handovers.fulfillment.show', $bloodRequest)
            ->with($result['auto_closed'] === 'expired' ? 'warning' : 'success', $message);
    }

    /**
     * Sweep all active blood requests to sync BAST counts and auto-close fulfilled/expired cases.
     */
    public function sweep(Request $request): RedirectResponse
    {
        $user = $request->user();
        $facilityId = $user->isHospitalStaff() && $user->facility_id ? (int) $user->facility_id : null;

        $summary = $this->syncService->sweepActiveRequests($facilityId);

        return redirect()
            ->route('handovers.fulfillment.index')
            ->with(
                'success',
                "Evaluasi siklus selesai ({$summary['evaluated']} permohonan aktif): {$summary['auto_closed_fulfilled']} ditutup otomatis Terpenuhi Penuh, {$summary['auto_closed_expired']} ditutup Kedaluwarsa, dan {$summary['updated_partial']} diperbarui Parsial."
            );
    }

    private function authorizeAccess(User $user, BloodRequest $bloodRequest): void
    {
        if ($user->isAdmin() || $user->isUddStaff()) {
            return;
        }

        if ($user->isSeeker()) {
            if ((int) $bloodRequest->requester_id === (int) $user->id) {
                return;
            }
            abort(403, 'Anda hanya dapat memantau progres pemenuhan permohonan darah milik Anda sendiri.');
        }

        if ($user->isHospitalStaff() && $user->facility_id && (int) $bloodRequest->facility_id !== (int) $user->facility_id) {
            $handledByFacility = \App\Models\BastHandover::where('blood_request_id', $bloodRequest->id)
                ->where('facility_id', $user->facility_id)
                ->exists()
                || \App\Models\CrossmatchTest::where('blood_request_id', $bloodRequest->id)
                    ->where('facility_id', $user->facility_id)
                    ->exists();

            if (! $handledByFacility) {
                abort(403, 'Anda hanya dapat mengelola pemenuhan permohonan darah yang terkait dengan rumah sakit Anda.');
            }
        }
    }
}

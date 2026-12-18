<?php

namespace App\Http\Controllers\DonorDiscovery;

use App\Enums\BloodRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\BloodRequest;
use App\Services\DonorDiscovery\BestMatchRecommendationService;
use App\Services\DonorDiscovery\DonorDiscoveryCatalogService;
use App\Services\DonorDiscovery\GeospatialDistanceService;
use App\Services\DonorDiscovery\TransfusionCompatibilityService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DonorDiscoveryController extends Controller
{
    public function __construct(
        private readonly DonorDiscoveryCatalogService $catalogService,
        private readonly GeospatialDistanceService $geospatialService,
        private readonly TransfusionCompatibilityService $compatibilityService,
        private readonly BestMatchRecommendationService $bestMatchService
    ) {}

    /**
     * Display the active emergency blood request catalog and personalized Best Match recommendations.
     */
    public function index(Request $request): View
    {
        return view('donor-discovery.index', $this->catalogService->buildCatalogViewData($request));
    }

    /**
     * Display privacy-safe clinical requirement details and hospital map navigation for an active request.
     */
    public function show(Request $request, BloodRequest $bloodRequest): View
    {
        $isExpired = $bloodRequest->expires_at !== null && $bloodRequest->expires_at->isPast();

        if ($bloodRequest->status !== BloodRequestStatus::ACTIVE || $isExpired) {
            abort(404, 'Permohonan darah ini sudah tidak aktif atau masa penayangannya telah berakhir.');
        }

        $bloodRequest->load(['facility.region']);
        $origin = $this->geospatialService->resolveOrigin($request);
        $this->catalogService->enrichWithGeospatialMetrics($bloodRequest, $origin);

        [$compatibilityMeta, $bestMatchMeta] = $this->evaluateViewerMatch($request, $bloodRequest);

        $nearbyRequests = BloodRequest::with(['facility.region'])
            ->active()
            ->whereColumn('bags_fulfilled', '<', 'bags_needed')
            ->where('id', '!=', $bloodRequest->id)
            ->take(6)
            ->get()
            ->map(fn (BloodRequest $item): BloodRequest => $this->catalogService->enrichWithGeospatialMetrics($item, $origin))
            ->sortBy(fn (BloodRequest $item): float => $item->getAttribute('distance_km') ?? 99999.0)
            ->take(3)
            ->values();

        return view('donor-discovery.show', [
            'bloodRequest' => $bloodRequest,
            'origin' => $origin,
            'compatibilityMeta' => $compatibilityMeta,
            'bestMatchMeta' => $bestMatchMeta,
            'patientInitials' => $this->catalogService->maskPatientName($bloodRequest->patient_name),
            'nearbyRequests' => $nearbyRequests,
        ]);
    }

    /**
     * @return array{0: array<string, mixed>|null, 1: array<string, mixed>|null}
     */
    private function evaluateViewerMatch(Request $request, BloodRequest $bloodRequest): array
    {
        $user = $request->user();
        if ($user === null || ! $user->isDonor()) {
            return [null, null];
        }

        $compatibilityMeta = $this->compatibilityService->evaluateForRequest($user->blood_type, $user->rhesus, $bloodRequest);
        $bloodRequest->setAttribute('compatibility_meta', $compatibilityMeta);

        $bestMatchMeta = ($user->blood_type !== null && $user->rhesus !== null)
            ? $this->bestMatchService->scoreRequestForDonor($user, $bloodRequest)
            : null;

        return [$compatibilityMeta, $bestMatchMeta];
    }
}

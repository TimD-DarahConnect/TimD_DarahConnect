<?php

namespace App\Http\Controllers\DonorDiscovery;

use App\Enums\BloodRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\BloodRequest;
use App\Models\BloodRequestBookmark;
use App\Services\DonorDiscovery\BestMatchRecommendationService;
use App\Services\DonorDiscovery\DonorDiscoveryCatalogService;
use App\Services\DonorDiscovery\GeospatialDistanceService;
use App\Services\DonorDiscovery\TransfusionCompatibilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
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

        $user = $request->user();
        $isBookmarked = ($user !== null && $user->isDonor())
            ? BloodRequestBookmark::query()
                ->where('user_id', $user->id)
                ->where('blood_request_id', $bloodRequest->id)
                ->exists()
            : false;

        $shareUrl = route('discovery.show', $bloodRequest);
        $shareText = $bloodRequest->getAttribute('share_text') ?? $this->catalogService->buildShareText($bloodRequest);

        return view('donor-discovery.show', [
            'bloodRequest' => $bloodRequest,
            'origin' => $origin,
            'compatibilityMeta' => $compatibilityMeta,
            'bestMatchMeta' => $bestMatchMeta,
            'patientInitials' => $this->catalogService->maskPatientName($bloodRequest->patient_name),
            'nearbyRequests' => $nearbyRequests,
            'isBookmarked' => $isBookmarked,
            'shareUrl' => $shareUrl,
            'shareText' => $shareText,
        ]);
    }

    /**
     * Display the authenticated donor's bookmarked emergency blood requests (watchlist).
     */
    public function bookmarks(Request $request): View
    {
        $user = $request->user();
        $origin = $this->geospatialService->resolveOrigin($request);

        $bookmarks = BloodRequestBookmark::query()
            ->with(['bloodRequest.facility.region'])
            ->where('user_id', $user->id)
            ->latest('created_at')
            ->get()
            ->filter(fn (BloodRequestBookmark $bookmark): bool => $bookmark->bloodRequest !== null)
            ->map(function (BloodRequestBookmark $bookmark) use ($origin, $user): BloodRequestBookmark {
                $bloodRequest = $bookmark->bloodRequest;
                $this->catalogService->enrichWithGeospatialMetrics($bloodRequest, $origin);

                $compatibilityMeta = $this->compatibilityService->evaluateForRequest(
                    $user->blood_type,
                    $user->rhesus,
                    $bloodRequest
                );
                $bloodRequest->setAttribute('compatibility_meta', $compatibilityMeta);

                return $bookmark;
            })
            ->values();

        return view('donor-discovery.bookmarks', [
            'bookmarks' => $bookmarks,
            'origin' => $origin,
        ]);
    }

    /**
     * Toggle an emergency blood request in the authenticated donor's bookmark watchlist.
     */
    public function toggleBookmark(Request $request, BloodRequest $bloodRequest): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        $existing = BloodRequestBookmark::query()
            ->where('user_id', $user->id)
            ->where('blood_request_id', $bloodRequest->id)
            ->first();

        if ($existing !== null) {
            $existing->delete();
            $bookmarked = false;
            $message = "Permohonan {$bloodRequest->request_code} dihapus dari permohonan tersimpan.";
        } else {
            $isExpired = $bloodRequest->expires_at !== null && $bloodRequest->expires_at->isPast();
            if ($bloodRequest->status !== BloodRequestStatus::ACTIVE || $isExpired) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Hanya permohonan darah aktif yang dapat disimpan.'], 422);
                }

                return back()->with('warning', 'Hanya permohonan darah aktif yang dapat disimpan.');
            }

            BloodRequestBookmark::create([
                'user_id' => $user->id,
                'blood_request_id' => $bloodRequest->id,
            ]);
            $bookmarked = true;
            $message = "Permohonan {$bloodRequest->request_code} berhasil disimpan.";
        }

        $count = BloodRequestBookmark::query()
            ->where('user_id', $user->id)
            ->count();

        if ($request->expectsJson()) {
            return response()->json([
                'bookmarked' => $bookmarked,
                'count' => $count,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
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

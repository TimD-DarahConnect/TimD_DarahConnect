<?php

namespace App\Http\Controllers\ExecutiveAnalytics;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Services\ExecutiveAnalytics\SupplyDemandAnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExecutiveAnalyticsController extends Controller
{
    public function __construct(
        private readonly SupplyDemandAnalyticsService $analyticsService
    ) {}

    /**
     * Display the executive cross-table supply-vs-demand analytics dashboard.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $staffFacility = $user->facility_id ? Facility::find($user->facility_id) : null;

        $scope = (string) $request->query('scope', $staffFacility ? 'facility' : 'network');
        if (! in_array($scope, ['facility', 'network'], true) || $staffFacility === null) {
            $scope = 'network';
        }

        $months = (int) $request->query('months', 6);
        $months = in_array($months, [6, 12], true) ? $months : 6;

        $facilityFilterId = $scope === 'facility' ? $staffFacility?->id : null;
        $analytics = $this->analyticsService->buildExecutiveOverview($facilityFilterId, $months);

        return view('executive-analytics.index', [
            'analytics' => $analytics,
            'scope' => $scope,
            'months' => $months,
            'staffFacility' => $staffFacility,
        ]);
    }

    /**
     * Return JSON analytics payload for dynamic chart refreshes and external audit tooling.
     */
    public function feed(Request $request): JsonResponse
    {
        $user = $request->user();
        $scope = (string) $request->query('scope', 'network');
        $months = (int) $request->query('months', 6);

        $facilityFilterId = ($scope === 'facility' && $user->facility_id)
            ? (int) $user->facility_id
            : null;

        return response()->json([
            'scope' => $facilityFilterId !== null ? 'facility' : 'network',
            'facility_id' => $facilityFilterId,
            'generated_at' => now()->toIso8601String(),
            'data' => $this->analyticsService->buildExecutiveOverview($facilityFilterId, $months),
        ]);
    }
}

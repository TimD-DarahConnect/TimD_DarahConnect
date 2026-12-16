<?php

namespace App\Http\Controllers\ExecutiveAnalytics;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Services\ExecutiveAnalytics\OperationalKpiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OperationalKpiController extends Controller
{
    public function __construct(
        private readonly OperationalKpiService $kpiService
    ) {}

    /**
     * Display the UDD Operational KPI Scorecard (response time, ABO fulfillment, screening failure rate).
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $staffFacility = $user->facility_id ? Facility::find($user->facility_id) : null;

        $scope = (string) $request->query('scope', $staffFacility ? 'facility' : 'network');
        if (! in_array($scope, ['facility', 'network'], true) || $staffFacility === null) {
            $scope = 'network';
        }

        $days = (int) $request->query('days', 90);
        $days = in_array($days, [30, 90, 180, 365], true) ? $days : 90;

        $facilityFilterId = $scope === 'facility' ? $staffFacility?->id : null;
        $scorecard = $this->kpiService->buildScorecard($facilityFilterId, $days);

        return view('executive-analytics.kpi', [
            'scorecard' => $scorecard,
            'scope' => $scope,
            'days' => $days,
            'staffFacility' => $staffFacility,
        ]);
    }

    /**
     * Return JSON KPI scorecard payload for dynamic dashboard refresh and external auditing.
     */
    public function feed(Request $request): JsonResponse
    {
        $user = $request->user();
        $scope = (string) $request->query('scope', 'network');
        $days = (int) $request->query('days', 90);
        $days = in_array($days, [30, 90, 180, 365], true) ? $days : 90;

        $facilityFilterId = ($scope === 'facility' && $user->facility_id)
            ? (int) $user->facility_id
            : null;

        return response()->json([
            'scope' => $facilityFilterId !== null ? 'facility' : 'network',
            'facility_id' => $facilityFilterId,
            'days' => $days,
            'generated_at' => now()->toIso8601String(),
            'data' => $this->kpiService->buildScorecard($facilityFilterId, $days),
        ]);
    }
}

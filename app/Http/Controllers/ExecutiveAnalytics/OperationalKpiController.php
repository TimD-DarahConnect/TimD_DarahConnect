<?php

namespace App\Http\Controllers\ExecutiveAnalytics;

use App\Services\ExecutiveAnalytics\OperationalKpiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OperationalKpiController extends BaseAnalyticsController
{
    private const DAY_WINDOW = ['key' => 'days', 'default' => 90, 'allowed' => [30, 90, 180, 365]];

    public function __construct(
        private readonly OperationalKpiService $kpiService
    ) {}

    /**
     * Display the UDD Operational KPI Scorecard (response time, ABO fulfillment, screening failure rate).
     */
    public function index(Request $request): View
    {
        $resolved = $this->resolveViewScope($request, self::DAY_WINDOW);

        return view('executive-analytics.kpi', [
            'scorecard' => $this->kpiService->buildScorecard($resolved['facilityFilterId'], $resolved['period']),
            'scope' => $resolved['scope'],
            'days' => $resolved['period'],
            'staffFacility' => $resolved['staffFacility'],
        ]);
    }

    /**
     * Return JSON KPI scorecard payload for dynamic dashboard refresh and external auditing.
     */
    public function feed(Request $request): JsonResponse
    {
        $resolved = $this->resolveFeedScope($request, self::DAY_WINDOW);

        return response()->json([
            'scope' => $resolved['scope'],
            'facility_id' => $resolved['facilityFilterId'],
            'days' => $resolved['period'],
            'generated_at' => now()->toIso8601String(),
            'data' => $this->kpiService->buildScorecard($resolved['facilityFilterId'], $resolved['period']),
        ]);
    }
}

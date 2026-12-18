<?php

namespace App\Http\Controllers\ExecutiveAnalytics;

use App\Services\ExecutiveAnalytics\SupplyDemandAnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExecutiveAnalyticsController extends BaseAnalyticsController
{
    private const MONTH_WINDOW = ['key' => 'months', 'default' => 6, 'allowed' => [6, 12]];

    public function __construct(
        private readonly SupplyDemandAnalyticsService $analyticsService
    ) {}

    /**
     * Display the executive cross-table supply-vs-demand analytics dashboard.
     */
    public function index(Request $request): View
    {
        $resolved = $this->resolveViewScope($request, self::MONTH_WINDOW);

        return view('executive-analytics.index', [
            'analytics' => $this->analyticsService->buildExecutiveOverview($resolved['facilityFilterId'], $resolved['period']),
            'scope' => $resolved['scope'],
            'months' => $resolved['period'],
            'staffFacility' => $resolved['staffFacility'],
        ]);
    }

    /**
     * Return JSON analytics payload for dynamic chart refreshes and external audit tooling.
     */
    public function feed(Request $request): JsonResponse
    {
        $resolved = $this->resolveFeedScope($request, self::MONTH_WINDOW);

        return response()->json([
            'scope' => $resolved['scope'],
            'facility_id' => $resolved['facilityFilterId'],
            'generated_at' => now()->toIso8601String(),
            'data' => $this->analyticsService->buildExecutiveOverview($resolved['facilityFilterId'], $resolved['period']),
        ]);
    }
}

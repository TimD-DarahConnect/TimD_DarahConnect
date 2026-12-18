<?php

namespace App\Http\Controllers\ExecutiveAnalytics;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use Illuminate\Http\Request;

abstract class BaseAnalyticsController extends Controller
{
    /**
     * Resolve institutional facility vs network scope and sanitize integer time-window query parameter.
     *
     * @param  array<string, mixed>  $windowSpec
     * @return array{staffFacility: Facility|null, scope: string, period: int, facilityFilterId: int|null}
     */
    protected function resolveViewScope(Request $request, array $windowSpec): array
    {
        $user = $request->user();
        $staffFacility = $user->facility_id ? Facility::find($user->facility_id) : null;

        $scope = (string) $request->query('scope', $staffFacility ? 'facility' : 'network');
        if (! in_array($scope, ['facility', 'network'], true) || $staffFacility === null) {
            $scope = 'network';
        }

        $period = $this->sanitizeWindow($request, $windowSpec);

        return [
            'staffFacility' => $staffFacility,
            'scope' => $scope,
            'period' => $period,
            'facilityFilterId' => $scope === 'facility' ? $staffFacility?->id : null,
        ];
    }

    /**
     * Resolve feed facility filter and sanitized time-window parameter for JSON API endpoints.
     *
     * @param  array<string, mixed>  $windowSpec
     * @return array{scope: string, facilityFilterId: int|null, period: int}
     */
    protected function resolveFeedScope(Request $request, array $windowSpec): array
    {
        $user = $request->user();
        $requestedScope = (string) $request->query('scope', 'network');
        $facilityFilterId = ($requestedScope === 'facility' && $user->facility_id)
            ? (int) $user->facility_id
            : null;

        return [
            'scope' => $facilityFilterId !== null ? 'facility' : 'network',
            'facilityFilterId' => $facilityFilterId,
            'period' => $this->sanitizeWindow($request, $windowSpec),
        ];
    }

    /**
     * @param  array<string, mixed>  $windowSpec
     */
    private function sanitizeWindow(Request $request, array $windowSpec): int
    {
        $key = (string) $windowSpec['key'];
        $default = (int) $windowSpec['default'];
        $allowed = $windowSpec['allowed'];

        $raw = (int) $request->query($key, $default);

        return in_array($raw, $allowed, true) ? $raw : $default;
    }
}

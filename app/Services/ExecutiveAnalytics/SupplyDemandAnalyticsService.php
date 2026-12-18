<?php

namespace App\Services\ExecutiveAnalytics;

use App\Enums\BloodComponent;
use App\Enums\BloodRequestStatus;
use App\Enums\BloodType;
use App\Enums\BloodUnitStatus;
use App\Enums\PhysicalExaminationStatus;
use App\Enums\Rhesus;
use App\Models\BloodRequest;
use App\Models\BloodUnit;
use App\Models\PhysicalExamination;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SupplyDemandAnalyticsService
{
    /**
     * Aggregate cross-table analytics combining emergency blood requests, cold-chain inventory units,
     * and daily clinical donation activity for executive monthly supply-vs-demand evaluation.
     *
     * @return array<string, mixed>
     */
    public function buildExecutiveOverview(?int $facilityId = null, int $months = 6): array
    {
        $months = in_array($months, [6, 12], true) ? $months : 6;
        $startMonth = now()->startOfMonth()->subMonths($months - 1);

        $datasets = $this->loadAnalyticsDatasets($startMonth, $facilityId);
        $monthBuckets = $this->buildMonthBuckets($startMonth, $months, $datasets);

        return [
            'months' => $months,
            'has_phlebotomy_table' => $datasets['has_donations'],
            'summary' => $this->buildOverviewSummary($datasets, $monthBuckets),
            'monthly_trend' => [
                'labels' => array_values(array_column($monthBuckets, 'label')),
                'demand_bags' => array_values(array_column($monthBuckets, 'demand_bags')),
                'fulfilled_bags' => array_values(array_column($monthBuckets, 'fulfilled_bags')),
                'supply_bags' => array_values(array_column($monthBuckets, 'supply_bags')),
                'donations_count' => array_values(array_column($monthBuckets, 'donations_count')),
            ],
            'component_breakdown' => $this->buildComponentBreakdown($datasets['available_units'], $datasets['active_requests']),
            'blood_group_balance' => $this->buildBloodGroupBalance($datasets['available_units'], $datasets['active_requests']),
            'daily_activity' => $this->buildRecentDailyActivity($datasets),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function loadAnalyticsDatasets(Carbon $startMonth, ?int $facilityId): array
    {
        $requests = BloodRequest::query()
            ->where('created_at', '>=', $startMonth)
            ->whereNotIn('status', [
                BloodRequestStatus::DRAFT->value,
                BloodRequestStatus::REJECTED->value,
                BloodRequestStatus::CANCELLED->value,
            ])
            ->get(['id', 'facility_id', 'blood_type', 'rhesus', 'component_type', 'bags_needed', 'bags_fulfilled', 'status', 'created_at']);

        $activeRequests = BloodRequest::query()
            ->active()
            ->get(['id', 'blood_type', 'rhesus', 'component_type', 'bags_needed', 'bags_fulfilled']);

        $units = Schema::hasTable('blood_units')
            ? BloodUnit::query()
                ->when($facilityId !== null, fn ($q) => $q->forFacility($facilityId))
                ->get(['id', 'facility_id', 'blood_type', 'rhesus', 'component_type', 'status', 'collection_date', 'expires_at', 'stored_at'])
            : collect();

        $hasDonations = Schema::hasTable('blood_donations');

        return [
            'requests' => $requests,
            'active_requests' => $activeRequests,
            'units' => $units,
            'available_units' => $units->filter(fn (BloodUnit $u): bool => $u->isAvailable()),
            'donation_dates' => $this->loadDonationDates($startMonth, $facilityId, $hasDonations),
            'has_donations' => $hasDonations,
        ];
    }

    /**
     * @return Collection<int, Carbon>
     */
    private function loadDonationDates(Carbon $startMonth, ?int $facilityId, bool $hasDonations): Collection
    {
        if ($hasDonations) {
            return DB::table('blood_donations')
                ->when($facilityId !== null, fn ($q) => $q->where('facility_id', $facilityId))
                ->where('collected_at', '>=', $startMonth)
                ->pluck('collected_at')
                ->map(fn ($ts): Carbon => Carbon::parse($ts));
        }

        if (Schema::hasTable('physical_examinations')) {
            return PhysicalExamination::query()
                ->when($facilityId !== null, fn ($q) => $q->forFacility($facilityId))
                ->where('eligibility_status', PhysicalExaminationStatus::ELIGIBLE->value)
                ->where('examined_at', '>=', $startMonth)
                ->pluck('examined_at')
                ->map(fn ($ts): Carbon => Carbon::parse($ts));
        }

        return collect();
    }

    /**
     * @param  array<string, mixed>  $datasets
     * @return array<string, array<string, mixed>>
     */
    private function buildMonthBuckets(Carbon $startMonth, int $months, array $datasets): array
    {
        $buckets = [];
        for ($i = 0; $i < $months; $i++) {
            $cursor = $startMonth->copy()->addMonths($i);
            $buckets[$cursor->format('Y-m')] = [
                'label' => $cursor->translatedFormat('M Y'),
                'demand_bags' => 0,
                'fulfilled_bags' => 0,
                'supply_bags' => 0,
                'donations_count' => 0,
            ];
        }

        foreach ($datasets['requests'] as $req) {
            $key = $req->created_at?->format('Y-m');
            if ($key !== null && isset($buckets[$key])) {
                $buckets[$key]['demand_bags'] += (int) $req->bags_needed;
                $buckets[$key]['fulfilled_bags'] += (int) $req->bags_fulfilled;
            }
        }

        foreach ($datasets['units'] as $unit) {
            $key = ($unit->collection_date ?? $unit->stored_at)?->format('Y-m');
            if ($key !== null && isset($buckets[$key])) {
                $buckets[$key]['supply_bags']++;
            }
        }

        foreach ($datasets['donation_dates'] as $date) {
            $key = $date->format('Y-m');
            if (isset($buckets[$key])) {
                $buckets[$key]['donations_count']++;
            }
        }

        return $buckets;
    }

    /**
     * @param  array<string, mixed>  $datasets
     * @param  array<string, array<string, mixed>>  $monthBuckets
     * @return array<string, mixed>
     */
    private function buildOverviewSummary(array $datasets, array $monthBuckets): array
    {
        /** @var Collection<int, BloodRequest> $requests */
        $requests = $datasets['requests'];
        /** @var Collection<int, BloodUnit> $availableUnits */
        $availableUnits = $datasets['available_units'];
        /** @var Collection<int, BloodUnit> $units */
        $units = $datasets['units'];

        $totalDemand = (int) $requests->sum('bags_needed');
        $totalAvailable = $availableUnits->count();
        $totalSupplyPeriod = array_sum(array_column($monthBuckets, 'supply_bags'));
        $coverageRatio = $totalDemand > 0
            ? round(($totalSupplyPeriod / $totalDemand) * 100, 1)
            : ($totalAvailable > 0 ? 100.0 : 0.0);

        return [
            'total_demand_bags' => $totalDemand,
            'total_supply_available' => $totalAvailable,
            'total_supply_period' => $totalSupplyPeriod,
            'total_donations_recorded' => $datasets['donation_dates']->count(),
            'supply_demand_ratio_pct' => $coverageRatio,
            'active_emergency_requests' => $datasets['active_requests']->count(),
            'near_expiry_units' => $availableUnits->filter(fn (BloodUnit $u): bool => $u->is_near_expiry)->count(),
            'reserved_units' => $units->filter(fn (BloodUnit $u): bool => $u->status === BloodUnitStatus::RESERVED)->count(),
        ];
    }

    /**
     * @param  Collection<int, BloodUnit>  $availableUnits
     * @param  Collection<int, BloodRequest>  $activeRequests
     * @return array<string, array<int, mixed>>
     */
    private function buildComponentBreakdown(Collection $availableUnits, Collection $activeRequests): array
    {
        $labels = [];
        $supply = [];
        $demand = [];

        foreach (BloodComponent::cases() as $comp) {
            $labels[] = $comp->value;
            $supply[] = $availableUnits->filter(fn (BloodUnit $u): bool => $u->component_type === $comp)->count();
            $demand[] = (int) $activeRequests
                ->filter(fn (BloodRequest $r): bool => $r->component_type === $comp)
                ->sum(fn (BloodRequest $r): int => max(0, (int) $r->bags_needed - (int) $r->bags_fulfilled));
        }

        return ['labels' => $labels, 'supply' => $supply, 'demand' => $demand];
    }

    /**
     * @param  Collection<int, BloodUnit>  $availableUnits
     * @param  Collection<int, BloodRequest>  $activeRequests
     * @return array<string, array<int, mixed>>
     */
    private function buildBloodGroupBalance(Collection $availableUnits, Collection $activeRequests): array
    {
        $labels = [];
        $supply = [];
        $demand = [];
        $matrix = [];

        foreach (BloodType::cases() as $bt) {
            foreach (Rhesus::cases() as $rh) {
                $group = $bt->value.$rh->value;
                $sup = $availableUnits->filter(fn (BloodUnit $u): bool => $u->blood_group_label === $group)->count();
                $dem = (int) $activeRequests
                    ->filter(fn (BloodRequest $r): bool => $r->blood_group_label === $group)
                    ->sum(fn (BloodRequest $r): int => max(0, (int) $r->bags_needed - (int) $r->bags_fulfilled));
                $net = $sup - $dem;

                $labels[] = $group;
                $supply[] = $sup;
                $demand[] = $dem;
                $matrix[] = [
                    'group' => $group,
                    'supply' => $sup,
                    'demand' => $dem,
                    'net' => $net,
                    'status' => $this->resolveBalanceStatus($sup, $dem, $net),
                ];
            }
        }

        return ['labels' => $labels, 'supply' => $supply, 'demand' => $demand, 'matrix' => $matrix];
    }

    private function resolveBalanceStatus(int $sup, int $dem, int $net): string
    {
        if ($net < 0) {
            return 'Defisit Kritis';
        }
        if ($sup === 0 && $dem === 0) {
            return 'Stok Kosong';
        }

        return $net === 0 ? 'Seimbang' : 'Surplus Aman';
    }

    /**
     * @param  array<string, mixed>  $datasets
     * @return array<int, array<string, mixed>>
     */
    private function buildRecentDailyActivity(array $datasets): array
    {
        $dailyRows = [];
        for ($d = 6; $d >= 0; $d--) {
            $day = today()->subDays($d);
            $dayStr = $day->toDateString();
            $dayRequests = $datasets['requests']->filter(fn (BloodRequest $r): bool => $r->created_at?->toDateString() === $dayStr);

            $dailyRows[] = [
                'date_label' => $day->translatedFormat('d M Y'),
                'requests_count' => $dayRequests->count(),
                'demand_bags' => (int) $dayRequests->sum('bags_needed'),
                'units_intake' => $datasets['units']->filter(fn (BloodUnit $u): bool => $u->collection_date?->toDateString() === $dayStr)->count(),
                'donations_recorded' => $datasets['donation_dates']->filter(fn (Carbon $dt): bool => $dt->toDateString() === $dayStr)->count(),
            ];
        }

        return array_reverse($dailyRows);
    }
}

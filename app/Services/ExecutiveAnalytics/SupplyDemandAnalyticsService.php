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

        $hasUnits = Schema::hasTable('blood_units');
        $hasExams = Schema::hasTable('physical_examinations');
        $hasDonations = Schema::hasTable('blood_donations');

        // 1. Emergency Requests (Demand)
        $requests = BloodRequest::query()
            ->where('created_at', '>=', $startMonth)
            ->whereNotIn('status', [
                BloodRequestStatus::DRAFT->value,
                BloodRequestStatus::REJECTED->value,
                BloodRequestStatus::CANCELLED->value,
            ])
            ->get([
                'id',
                'facility_id',
                'blood_type',
                'rhesus',
                'component_type',
                'bags_needed',
                'bags_fulfilled',
                'status',
                'created_at',
            ]);

        $activeRequests = BloodRequest::query()
            ->active()
            ->get(['id', 'blood_type', 'rhesus', 'component_type', 'bags_needed', 'bags_fulfilled']);

        // 2. Cold-Chain Blood Inventory Units (Supply)
        $units = $hasUnits
            ? BloodUnit::query()
                ->when($facilityId !== null, fn ($q) => $q->forFacility($facilityId))
                ->get([
                    'id',
                    'facility_id',
                    'blood_type',
                    'rhesus',
                    'component_type',
                    'status',
                    'collection_date',
                    'expires_at',
                    'stored_at',
                ])
            : collect();

        $availableUnits = $units->filter(fn (BloodUnit $u): bool => $u->isAvailable());
        $nearExpiryUnits = $availableUnits->filter(fn (BloodUnit $u): bool => $u->is_near_expiry);

        // 3. Clinical Donation Activity (Phlebotomy when available, otherwise Eligible Physical Exams)
        $donationDates = collect();
        if ($hasDonations) {
            $donationDates = DB::table('blood_donations')
                ->when($facilityId !== null, fn ($q) => $q->where('facility_id', $facilityId))
                ->where('collected_at', '>=', $startMonth)
                ->pluck('collected_at')
                ->map(fn ($ts) => Carbon::parse($ts));
        } elseif ($hasExams) {
            $donationDates = PhysicalExamination::query()
                ->when($facilityId !== null, fn ($q) => $q->forFacility($facilityId))
                ->where('eligibility_status', PhysicalExaminationStatus::ELIGIBLE->value)
                ->where('examined_at', '>=', $startMonth)
                ->pluck('examined_at')
                ->map(fn ($ts) => Carbon::parse($ts));
        }

        // Monthly series buckets
        $monthBuckets = [];
        for ($i = 0; $i < $months; $i++) {
            $cursor = $startMonth->copy()->addMonths($i);
            $key = $cursor->format('Y-m');
            $monthBuckets[$key] = [
                'label' => $cursor->translatedFormat('M Y'),
                'demand_bags' => 0,
                'fulfilled_bags' => 0,
                'supply_bags' => 0,
                'donations_count' => 0,
            ];
        }

        foreach ($requests as $req) {
            $key = $req->created_at?->format('Y-m');
            if ($key !== null && isset($monthBuckets[$key])) {
                $monthBuckets[$key]['demand_bags'] += (int) $req->bags_needed;
                $monthBuckets[$key]['fulfilled_bags'] += (int) $req->bags_fulfilled;
            }
        }

        foreach ($units as $unit) {
            $refDate = $unit->collection_date ?? $unit->stored_at;
            $key = $refDate?->format('Y-m');
            if ($key !== null && isset($monthBuckets[$key])) {
                $monthBuckets[$key]['supply_bags']++;
            }
        }

        foreach ($donationDates as $date) {
            $key = $date->format('Y-m');
            if (isset($monthBuckets[$key])) {
                $monthBuckets[$key]['donations_count']++;
            }
        }

        // Component composition (PRC, WB, TC, FFP)
        $componentLabels = [];
        $componentSupply = [];
        $componentDemand = [];
        foreach (BloodComponent::cases() as $comp) {
            $componentLabels[] = $comp->value;
            $componentSupply[] = $availableUnits->filter(fn (BloodUnit $u): bool => $u->component_type === $comp)->count();
            $componentDemand[] = (int) $activeRequests
                ->filter(fn (BloodRequest $r): bool => $r->component_type === $comp)
                ->sum(fn (BloodRequest $r): int => max(0, (int) $r->bags_needed - (int) $r->bags_fulfilled));
        }

        // 8 Blood Group Supply vs Active Demand Balance
        $bloodGroupLabels = [];
        $bloodGroupSupply = [];
        $bloodGroupDemand = [];
        $bloodGroupMatrix = [];

        foreach (BloodType::cases() as $bt) {
            foreach (Rhesus::cases() as $rh) {
                $group = $bt->value.$rh->value;
                $sup = $availableUnits->filter(fn (BloodUnit $u): bool => $u->blood_group_label === $group)->count();
                $dem = (int) $activeRequests
                    ->filter(fn (BloodRequest $r): bool => $r->blood_group_label === $group)
                    ->sum(fn (BloodRequest $r): int => max(0, (int) $r->bags_needed - (int) $r->bags_fulfilled));
                $net = $sup - $dem;

                $bloodGroupLabels[] = $group;
                $bloodGroupSupply[] = $sup;
                $bloodGroupDemand[] = $dem;
                $bloodGroupMatrix[] = [
                    'group' => $group,
                    'supply' => $sup,
                    'demand' => $dem,
                    'net' => $net,
                    'status' => match (true) {
                        $net < 0 => 'Defisit Kritis',
                        $sup === 0 && $dem === 0 => 'Stok Kosong',
                        $net === 0 => 'Seimbang',
                        default => 'Surplus Aman',
                    },
                ];
            }
        }

        // Last 7 days daily cross-table operational log
        $dailyRows = [];
        for ($d = 6; $d >= 0; $d--) {
            $day = today()->subDays($d);
            $dayStr = $day->toDateString();

            $dayRequests = $requests->filter(fn (BloodRequest $r): bool => $r->created_at?->toDateString() === $dayStr);
            $dayUnitsIn = $units->filter(fn (BloodUnit $u): bool => $u->collection_date?->toDateString() === $dayStr);
            $dayDonations = $donationDates->filter(fn (Carbon $dt): bool => $dt->toDateString() === $dayStr);

            $dailyRows[] = [
                'date_label' => $day->translatedFormat('d M Y'),
                'requests_count' => $dayRequests->count(),
                'demand_bags' => (int) $dayRequests->sum('bags_needed'),
                'units_intake' => $dayUnitsIn->count(),
                'donations_recorded' => $dayDonations->count(),
            ];
        }

        $totalDemandBags = (int) $requests->sum('bags_needed');
        $totalSupplyAvailable = $availableUnits->count();
        $totalSupplyUnitsPeriod = array_sum(array_column($monthBuckets, 'supply_bags'));
        $coverageRatio = $totalDemandBags > 0
            ? round(($totalSupplyUnitsPeriod / $totalDemandBags) * 100, 1)
            : ($totalSupplyAvailable > 0 ? 100.0 : 0.0);

        return [
            'months' => $months,
            'has_phlebotomy_table' => $hasDonations,
            'summary' => [
                'total_demand_bags' => $totalDemandBags,
                'total_supply_available' => $totalSupplyAvailable,
                'total_supply_period' => $totalSupplyUnitsPeriod,
                'total_donations_recorded' => $donationDates->count(),
                'supply_demand_ratio_pct' => $coverageRatio,
                'active_emergency_requests' => $activeRequests->count(),
                'near_expiry_units' => $nearExpiryUnits->count(),
                'reserved_units' => $units->filter(fn (BloodUnit $u): bool => $u->status === BloodUnitStatus::RESERVED)->count(),
            ],
            'monthly_trend' => [
                'labels' => array_values(array_column($monthBuckets, 'label')),
                'demand_bags' => array_values(array_column($monthBuckets, 'demand_bags')),
                'fulfilled_bags' => array_values(array_column($monthBuckets, 'fulfilled_bags')),
                'supply_bags' => array_values(array_column($monthBuckets, 'supply_bags')),
                'donations_count' => array_values(array_column($monthBuckets, 'donations_count')),
            ],
            'component_breakdown' => [
                'labels' => $componentLabels,
                'supply' => $componentSupply,
                'demand' => $componentDemand,
            ],
            'blood_group_balance' => [
                'labels' => $bloodGroupLabels,
                'supply' => $bloodGroupSupply,
                'demand' => $bloodGroupDemand,
                'matrix' => $bloodGroupMatrix,
            ],
            'daily_activity' => array_reverse($dailyRows),
        ];
    }
}

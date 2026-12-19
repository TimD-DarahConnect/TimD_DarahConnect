<?php

namespace App\Services\ExecutiveAnalytics;

use App\Enums\BloodComponent;
use App\Enums\BloodRequestStatus;
use App\Enums\BloodType;
use App\Enums\Rhesus;
use App\Models\BloodDonation;
use App\Models\BloodRequest;
use App\Models\BloodUnit;
use App\Models\Facility;
use App\Models\InventoryMutation;
use App\Models\Region;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class AuditReportService
{
    /**
     * Normalize and sanitize multi-dimensional analytics filter query parameters.
     *
     * @return array{date_from: string, date_to: string, region_id: int|null, facility_id: int|null, component_type: string}
     */
    public function resolveFilters(Request $request): array
    {
        $defaultFrom = today()->subDays(90)->toDateString();
        $defaultTo = today()->toDateString();

        $dateFrom = $this->safeDateString((string) $request->query('date_from', $defaultFrom), $defaultFrom);
        $dateTo = $this->safeDateString((string) $request->query('date_to', $defaultTo), $defaultTo);

        if ($dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $regionId = $request->filled('region_id') ? (int) $request->query('region_id') : null;
        if ($regionId !== null && $regionId <= 0) {
            $regionId = null;
        }

        $facilityId = $request->filled('facility_id') ? (int) $request->query('facility_id') : null;
        if ($facilityId !== null && $facilityId <= 0) {
            $facilityId = null;
        }

        $componentType = (string) $request->query('component_type', 'all');
        if ($componentType !== 'all' && ! in_array($componentType, BloodComponent::values(), true)) {
            $componentType = 'all';
        }

        return [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'region_id' => $regionId,
            'facility_id' => $facilityId,
            'component_type' => $componentType,
        ];
    }

    /**
     * Build a multi-dimensional filtered executive audit dataset suitable for web preview,
     * regulatory DomPDF export, and multi-sheet Excel (.xlsx) workbook export.
     *
     * @param  array{date_from: string, date_to: string, region_id: int|null, facility_id: int|null, component_type: string}  $filters
     * @return array<string, mixed>
     */
    public function buildAuditReport(array $filters): array
    {
        $fromTs = Carbon::parse($filters['date_from'])->startOfDay();
        $toTs = Carbon::parse($filters['date_to'])->endOfDay();

        $regionId = $filters['region_id'];
        $facilityId = $filters['facility_id'];
        $component = $filters['component_type'] !== 'all' ? $filters['component_type'] : null;

        // Resolve matching facility IDs if region filter is active
        $allowedFacilityIds = null;
        if ($facilityId !== null) {
            $allowedFacilityIds = [$facilityId];
        } elseif ($regionId !== null) {
            $allowedFacilityIds = Facility::where('region_id', $regionId)->pluck('id')->all();
        }

        // 1. Filtered Emergency Blood Requests
        $requests = BloodRequest::query()
            ->with(['facility.region', 'requester'])
            ->whereBetween('created_at', [$fromTs, $toTs])
            ->whereNotIn('status', [
                BloodRequestStatus::DRAFT->value,
                BloodRequestStatus::CANCELLED->value,
            ])
            ->when($allowedFacilityIds !== null, fn ($q) => $q->whereIn('facility_id', $allowedFacilityIds))
            ->when($component !== null, fn ($q) => $q->where('component_type', $component))
            ->latest('created_at')
            ->get();

        // 2. Filtered Cold-Chain Blood Inventory Units
        $units = Schema::hasTable('blood_units')
            ? BloodUnit::query()
                ->with(['facility.region', 'recorder'])
                ->whereBetween('stored_at', [$fromTs, $toTs])
                ->when($allowedFacilityIds !== null, fn ($q) => $q->whereIn('facility_id', $allowedFacilityIds))
                ->when($component !== null, fn ($q) => $q->where('component_type', $component))
                ->latest('stored_at')
                ->get()
            : collect();

        // 3. Filtered Clinical Phlebotomy Donations
        $donations = Schema::hasTable('blood_donations') && class_exists(BloodDonation::class)
            ? BloodDonation::query()
                ->with(['facility.region'])
                ->whereBetween('collected_at', [$fromTs, $toTs])
                ->when($allowedFacilityIds !== null, fn ($q) => $q->whereIn('facility_id', $allowedFacilityIds))
                ->when($component !== null, fn ($q) => $q->where('component_type', $component))
                ->latest('collected_at')
                ->get()
            : collect();

        // 4. Filtered Stock Mutations
        $mutationsCount = 0;
        if (Schema::hasTable('inventory_mutations') && class_exists(InventoryMutation::class)) {
            $mutationsCount = InventoryMutation::query()
                ->whereBetween('mutated_at', [$fromTs, $toTs])
                ->when($allowedFacilityIds !== null, fn ($q) => $q->whereIn('facility_id', $allowedFacilityIds))
                ->when($component !== null, fn ($q) => $q->whereHas('bloodUnit', fn ($uq) => $uq->where('component_type', $component)))
                ->count();
        }

        // Executive Summary Metrics
        $totalBagsNeeded = (int) $requests->sum('bags_needed');
        $totalBagsFulfilled = (int) $requests->sum('bags_fulfilled');
        $fulfillmentRatePct = $totalBagsNeeded > 0
            ? round(($totalBagsFulfilled / $totalBagsNeeded) * 100, 1)
            : 0.0;
        $availableUnitsCount = $units->filter(fn (BloodUnit $u): bool => $u->isAvailable())->count();

        // 8 ABO/Rhesus Group Audit Breakdown
        $aboSummary = [];
        foreach (BloodType::cases() as $bt) {
            foreach (Rhesus::cases() as $rh) {
                $group = $bt->value.$rh->value;
                $gReqs = $requests->filter(fn (BloodRequest $r): bool => $r->blood_group_label === $group);
                $gUnits = $units->filter(fn (BloodUnit $u): bool => $u->blood_group_label === $group);
                $gDons = $donations->filter(fn (BloodDonation $d): bool => $d->blood_group_label === $group);

                $needed = (int) $gReqs->sum('bags_needed');
                $fulfilled = (int) $gReqs->sum('bags_fulfilled');

                $aboSummary[] = [
                    'group' => $group,
                    'requests_count' => $gReqs->count(),
                    'bags_needed' => $needed,
                    'bags_fulfilled' => $fulfilled,
                    'fulfillment_rate_pct' => $needed > 0 ? round(($fulfilled / $needed) * 100, 1) : 0.0,
                    'units_stored' => $gUnits->count(),
                    'units_available' => $gUnits->filter(fn (BloodUnit $u): bool => $u->isAvailable())->count(),
                    'donations_count' => $gDons->count(),
                ];
            }
        }

        // 4 Component Audit Breakdown
        $componentSummary = [];
        foreach (BloodComponent::cases() as $comp) {
            if ($component !== null && $comp->value !== $component) {
                continue;
            }
            $cReqs = $requests->filter(fn (BloodRequest $r): bool => $r->component_type === $comp);
            $cUnits = $units->filter(fn (BloodUnit $u): bool => $u->component_type === $comp);
            $cDons = $donations->filter(fn (BloodDonation $d): bool => $d->component_type === $comp);

            $componentSummary[] = [
                'code' => $comp->value,
                'label' => $comp->label(),
                'bags_needed' => (int) $cReqs->sum('bags_needed'),
                'bags_fulfilled' => (int) $cReqs->sum('bags_fulfilled'),
                'units_stored' => $cUnits->count(),
                'units_available' => $cUnits->filter(fn (BloodUnit $u): bool => $u->isAvailable())->count(),
                'donations_count' => $cDons->count(),
            ];
        }

        $regionLabel = $regionId !== null ? (Region::find($regionId)?->name ?? "Wilayah #{$regionId}") : 'Semua Wilayah';
        $facilityLabel = $facilityId !== null ? (Facility::find($facilityId)?->name ?? "Faskes #{$facilityId}") : 'Semua Fasilitas Kesehatan';
        $componentLabel = $component !== null ? BloodComponent::from($component)->label() : 'Semua Komponen (PRC, WB, TC, FFP)';

        return [
            'filters' => $filters,
            'filter_labels' => [
                'period' => Carbon::parse($filters['date_from'])->translatedFormat('d M Y').' s.d. '.Carbon::parse($filters['date_to'])->translatedFormat('d M Y'),
                'region' => $regionLabel,
                'facility' => $facilityLabel,
                'component' => $componentLabel,
            ],
            'generated_at' => now(),
            'summary' => [
                'total_requests' => $requests->count(),
                'total_bags_needed' => $totalBagsNeeded,
                'total_bags_fulfilled' => $totalBagsFulfilled,
                'fulfillment_rate_pct' => $fulfillmentRatePct,
                'total_units_stored' => $units->count(),
                'units_available_now' => $availableUnitsCount,
                'total_donations' => $donations->count(),
                'total_mutations' => $mutationsCount,
            ],
            'abo_summary' => $aboSummary,
            'component_summary' => $componentSummary,
            'requests' => $requests,
            'units' => $units,
        ];
    }

    private function safeDateString(string $raw, string $fallback): string
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($raw))) {
            return $fallback;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', trim($raw))->toDateString();
        } catch (\Throwable) {
            return $fallback;
        }
    }
}

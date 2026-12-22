<?php

namespace App\Services\DonorDiscovery;

use App\Enums\BloodComponent;
use App\Enums\BloodType;
use App\Enums\Rhesus;
use App\Enums\UrgencyLevel;
use App\Models\BloodRequest;
use App\Models\BloodRequestBookmark;
use App\Models\Region;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class DonorDiscoveryCatalogService
{
    private const URGENCY_RANKS = [
        'critical' => 1,
        'urgent' => 2,
        'standard' => 3,
    ];

    public function __construct(
        private readonly GeospatialDistanceService $geospatialService,
        private readonly TransfusionCompatibilityService $compatibilityService,
        private readonly BestMatchRecommendationService $bestMatchService
    ) {}

    /**
     * Assemble all view payload data for the active emergency request discovery catalog.
     *
     * @return array<string, mixed>
     */
    public function buildCatalogViewData(Request $request): array
    {
        $origin = $this->geospatialService->resolveOrigin($request);
        $user = $request->user();
        $readiness = $this->bestMatchService->evaluateDonorReadiness($user);
        $filters = $this->resolveCatalogFilters($request);

        $counts = $this->countCatalogTotals($user, (bool) $readiness['is_ready']);
        $context = [
            'origin' => $origin,
            'user' => $user,
            'readiness' => $readiness,
            'filters' => $filters,
        ];

        [$sortedItems, $reachSummary] = $filters['activeTab'] === 'best_match'
            ? $this->loadBestMatchCatalog($context)
            : $this->loadAllActiveCatalog($context);

        $bookmarkedIds = ($user !== null && $user->isDonor())
            ? BloodRequestBookmark::query()
                ->where('user_id', $user->id)
                ->pluck('blood_request_id')
                ->all()
            : [];

        return array_merge($filters, [
            'bestMatchReadiness' => $readiness,
            'allActiveRequestsCount' => $counts['all'],
            'bestMatchTotalCount' => $counts['best_match'],
            'bookmarkedIds' => $bookmarkedIds,
            'bookmarkedCount' => count($bookmarkedIds),
            'requests' => $sortedItems,
            'origin' => $origin,
            'compatibilityReachSummary' => $reachSummary,
            'bloodTypes' => BloodType::cases(),
            'rhesusOptions' => Rhesus::cases(),
            'componentOptions' => BloodComponent::cases(),
            'regionsByProvince' => Region::query()->orderBy('province_name')->orderBy('name')->get()->groupBy('province_name'),
            'summary' => $this->buildCatalogSummary($sortedItems, $filters['activeTab']),
            'mapMarkers' => $this->buildMapMarkers($sortedItems, $origin),
        ]);
    }

    /**
     * Enrich an active blood request with origin distance, travel estimate, and privacy-safe masked patient name.
     *
     * @param  array<string, mixed>  $origin
     */
    public function enrichWithGeospatialMetrics(BloodRequest $bloodRequest, array $origin): BloodRequest
    {
        $facility = $bloodRequest->facility;
        $distanceKm = isset($facility->latitude, $facility->longitude)
            ? $this->geospatialService->calculateDistanceKm(
                (float) $origin['latitude'],
                (float) $origin['longitude'],
                (float) $facility->latitude,
                (float) $facility->longitude
            )
            : null;

        $bloodRequest->setAttribute('distance_km', $distanceKm);
        $bloodRequest->setAttribute('distance_label', $this->geospatialService->formatDistance($distanceKm));
        $bloodRequest->setAttribute('estimated_minutes', $this->geospatialService->estimateTravelMinutes($distanceKm));
        $bloodRequest->setAttribute('masked_patient_name', $this->maskPatientName((string) $bloodRequest->patient_name));
        $bloodRequest->setAttribute('share_text', $this->buildShareText($bloodRequest));

        return $bloodRequest;
    }

    /**
     * Build a structured, ready-to-share official message containing clinical need and canonical URL.
     */
    public function buildShareText(BloodRequest $bloodRequest): string
    {
        return implode("\n", [
            '[DarahConnect] Permohonan Darah Darurat',
            sprintf(
                'Butuh: %d kantong %s (%s)',
                $bloodRequest->remaining_bags,
                $bloodRequest->blood_group_label,
                $bloodRequest->component_type->value
            ),
            sprintf('Lokasi: %s', $bloodRequest->facility?->name ?? 'Faskes Terverifikasi'),
            sprintf('Urgensi: %s', $bloodRequest->urgency_level->label()),
            sprintf('Kode Kasus: %s', $bloodRequest->request_code),
            '',
            'Bantu atau bagikan tautan resmi ini kepada kerabat yang cocok:',
            route('discovery.show', $bloodRequest),
        ]);
    }

    public function maskPatientName(string $name): string
    {
        $trimmed = trim($name);
        if ($trimmed === '') {
            return 'Pasien Rawat Inap';
        }

        $honorifics = ['tn.', 'ny.', 'nn.', 'an.', 'sdr.', 'sdri.', 'by.'];
        $words = preg_split('/\s+/', $trimmed);
        $masked = [];

        foreach ($words as $index => $word) {
            if ($index === 0 && in_array(mb_strtolower($word), $honorifics, true)) {
                $masked[] = $word;
                continue;
            }

            $len = mb_strlen($word);
            $masked[] = ($index <= 1 && $len > 2)
                ? mb_substr($word, 0, 2).str_repeat('*', min(4, $len - 2))
                : mb_substr($word, 0, 1).'.';
        }

        return implode(' ', $masked);
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveCatalogFilters(Request $request): array
    {
        $activeTab = $this->sanitizeAllowed((string) $request->query('tab', 'all'), ['all', 'best_match'], 'all');
        $sortBy = $this->sanitizeAllowed((string) $request->query('sort', 'urgency_nearest'), ['urgency_nearest', 'nearest', 'urgency', 'deadline'], 'urgency_nearest');
        $matchMode = $this->sanitizeAllowed((string) $request->query('match_mode', 'compatible'), ['compatible', 'exact'], 'compatible');

        $bloodTypeFilter = $this->sanitizeAllowed(strtoupper(trim((string) $request->query('blood_type', ''))), BloodType::values(), '');
        $rhesusFilter = $this->sanitizeAllowed(trim((string) $request->query('rhesus', '')), Rhesus::values(), '');
        $componentFilter = $this->sanitizeAllowed(strtoupper(trim((string) $request->query('component', ''))), BloodComponent::values(), '');

        $rawRegionId = $request->query('region_id');
        $selectedRegion = (is_numeric($rawRegionId) && (int) $rawRegionId > 0) ? Region::find((int) $rawRegionId) : null;
        $regionIdFilter = $selectedRegion?->id;
        $searchQuery = trim((string) $request->query('q', ''));

        $hasActiveFilters = ($activeTab === 'all' && ($bloodTypeFilter !== '' || $rhesusFilter !== ''))
            || $componentFilter !== ''
            || $regionIdFilter !== null
            || $searchQuery !== '';

        return compact(
            'activeTab',
            'sortBy',
            'matchMode',
            'bloodTypeFilter',
            'rhesusFilter',
            'componentFilter',
            'regionIdFilter',
            'selectedRegion',
            'searchQuery',
            'hasActiveFilters'
        );
    }

    /**
     * @param  array<int, string>  $allowed
     */
    private function sanitizeAllowed(string $value, array $allowed, string $fallback): string
    {
        return in_array($value, $allowed, true) ? $value : $fallback;
    }

    /**
     * @return array{all: int, best_match: int}
     */
    private function countCatalogTotals(?User $user, bool $isReady): array
    {
        $all = $this->baseActiveQuery()->count();
        if (! $isReady || $user === null) {
            return ['all' => $all, 'best_match' => 0];
        }

        $bmQuery = $this->baseActiveQuery();
        $this->compatibilityService->applyDonorCompatibilityScope($bmQuery, $user->blood_type?->value, $user->rhesus?->value);

        return ['all' => $all, 'best_match' => $bmQuery->count()];
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array{0: Collection<int, BloodRequest>, 1: array<string, mixed>|null}
     */
    private function loadBestMatchCatalog(array $context): array
    {
        /** @var User|null $user */
        $user = $context['user'];
        if (! $context['readiness']['is_ready'] || $user === null) {
            return [collect(), null];
        }

        $filters = $context['filters'];
        $query = $this->baseActiveQuery()->with(['facility.region']);
        $this->compatibilityService->applyDonorCompatibilityScope(
            $query,
            $user->blood_type?->value,
            $user->rhesus?->value,
            $filters['componentFilter'] ?: null
        );
        $this->applyCommonFilters($query, $filters);

        $enriched = $query->get()->map(function (BloodRequest $req) use ($context, $user): BloodRequest {
            $this->enrichWithGeospatialMetrics($req, $context['origin']);
            $req->setAttribute('compatibility_meta', $this->compatibilityService->evaluateForRequest($user->blood_type, $user->rhesus, $req));

            return $req;
        });

        $sorted = $this->bestMatchService->rankForDonor($user, $enriched);
        $reach = $this->compatibilityService->summarizeDonorReach($user->blood_type, $user->rhesus, $filters['componentFilter'] ?: null);

        return [$sorted, $reach];
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array{0: Collection<int, BloodRequest>, 1: array<string, mixed>|null}
     */
    private function loadAllActiveCatalog(array $context): array
    {
        $filters = $context['filters'];
        $query = $this->baseActiveQuery()->with(['facility.region']);
        $this->applyCommonFilters($query, $filters);
        $this->applyBloodGroupFilter($query, $filters);

        [$refAbo, $refRhesus] = $this->resolveReferenceBloodGroup($context['user'], $filters);
        $shouldScore = $context['readiness']['is_ready']
            && $context['user'] !== null
            && $filters['bloodTypeFilter'] === ''
            && $filters['rhesusFilter'] === '';

        $items = $query->get()->map(function (BloodRequest $req) use ($context, $refAbo, $refRhesus, $shouldScore): BloodRequest {
            $this->enrichWithGeospatialMetrics($req, $context['origin']);
            if ($refAbo !== null && $refRhesus !== null) {
                $req->setAttribute('compatibility_meta', $this->compatibilityService->evaluateForRequest($refAbo, $refRhesus, $req));
            }
            if ($shouldScore) {
                $req->setAttribute('best_match_meta', $this->bestMatchService->scoreRequestForDonor($context['user'], $req));
            }

            return $req;
        });

        $reach = ($filters['matchMode'] === 'compatible' && ($filters['bloodTypeFilter'] !== '' || $filters['rhesusFilter'] !== ''))
            ? $this->compatibilityService->summarizeDonorReach(
                $filters['bloodTypeFilter'] ?: null,
                $filters['rhesusFilter'] ?: null,
                $filters['componentFilter'] ?: null
            )
            : null;

        return [$this->sortCatalog($items, $filters['sortBy'])->values(), $reach];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyCommonFilters(Builder $query, array $filters): void
    {
        if ($filters['componentFilter'] !== '') {
            $query->where('component_type', $filters['componentFilter']);
        }

        if ($filters['regionIdFilter'] !== null) {
            $regionId = $filters['regionIdFilter'];
            $query->whereHas('facility', fn (Builder $fq) => $fq->where('region_id', $regionId));
        }

        if ($filters['searchQuery'] !== '') {
            $this->applyKeywordSearch($query, (string) $filters['searchQuery']);
        }
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyBloodGroupFilter(Builder $query, array $filters): void
    {
        $abo = $filters['bloodTypeFilter'];
        $rh = $filters['rhesusFilter'];
        if ($abo === '' && $rh === '') {
            return;
        }

        if ($filters['matchMode'] === 'compatible') {
            $this->compatibilityService->applyDonorCompatibilityScope($query, $abo ?: null, $rh ?: null, $filters['componentFilter'] ?: null);

            return;
        }

        if ($abo !== '') {
            $query->where('blood_type', $abo);
        }
        if ($rh !== '') {
            $query->where('rhesus', $rh);
        }
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: string|null, 1: string|null}
     */
    private function resolveReferenceBloodGroup(?User $user, array $filters): array
    {
        if ($filters['matchMode'] === 'compatible' && $filters['bloodTypeFilter'] !== '' && $filters['rhesusFilter'] !== '') {
            return [$filters['bloodTypeFilter'], $filters['rhesusFilter']];
        }

        if ($user !== null && $user->isDonor() && $user->blood_type !== null && $user->rhesus !== null) {
            return [$user->blood_type->value, $user->rhesus->value];
        }

        return [null, null];
    }

    private function baseActiveQuery(): Builder
    {
        return BloodRequest::query()
            ->active()
            ->whereColumn('bags_fulfilled', '<', 'bags_needed');
    }

    private function applyKeywordSearch(Builder $query, string $searchQuery): void
    {
        $like = '%'.$searchQuery.'%';

        $query->where(function (Builder $q) use ($like): void {
            $q->where('request_code', 'like', $like)
                ->orWhere('clinical_diagnosis', 'like', $like)
                ->orWhere('component_type', 'like', $like)
                ->orWhereHas('facility', function (Builder $fq) use ($like): void {
                    $fq->where('name', 'like', $like)
                        ->orWhere('address', 'like', $like)
                        ->orWhereHas('region', fn (Builder $rq) => $rq->where('name', 'like', $like)->orWhere('province_name', 'like', $like));
                });
        });
    }

    /**
     * @param  Collection<int, BloodRequest>  $items
     * @return Collection<int, BloodRequest>
     */
    private function sortCatalog(Collection $items, string $sortBy): Collection
    {
        return $items->sort(fn (BloodRequest $a, BloodRequest $b): int => $this->compareRequests($a, $b, $sortBy));
    }

    private function compareRequests(BloodRequest $a, BloodRequest $b, string $sortBy): int
    {
        $urgCmp = (self::URGENCY_RANKS[$a->urgency_level->value] ?? 3) <=> (self::URGENCY_RANKS[$b->urgency_level->value] ?? 3);
        $distCmp = ($a->getAttribute('distance_km') ?? 99999.0) <=> ($b->getAttribute('distance_km') ?? 99999.0);
        $deadCmp = ($a->needed_at?->getTimestamp() ?? PHP_INT_MAX) <=> ($b->needed_at?->getTimestamp() ?? PHP_INT_MAX);

        if ($sortBy === 'nearest') {
            return $distCmp ?: ($urgCmp ?: $deadCmp);
        }
        if ($sortBy === 'urgency') {
            $hbCmp = ($a->hemoglobin_level ?? 99.0) <=> ($b->hemoglobin_level ?? 99.0);

            return $urgCmp ?: ($hbCmp ?: $deadCmp);
        }
        if ($sortBy === 'deadline') {
            return $deadCmp ?: ($urgCmp ?: $distCmp);
        }

        return $urgCmp ?: ($distCmp ?: $deadCmp);
    }

    /**
     * @param  Collection<int, BloodRequest>  $sortedItems
     * @return array<string, mixed>
     */
    private function buildCatalogSummary(Collection $sortedItems, string $activeTab): array
    {
        return [
            'active_cases' => $sortedItems->count(),
            'critical_cases' => $sortedItems->filter(fn (BloodRequest $r): bool => $r->urgency_level === UrgencyLevel::CRITICAL)->count(),
            'remaining_bags' => (int) $sortedItems->sum(fn (BloodRequest $r): int => $r->remaining_bags),
            'nearest_distance_label' => $sortedItems->isNotEmpty()
                ? $this->geospatialService->formatDistance($sortedItems->min(fn (BloodRequest $r): ?float => $r->getAttribute('distance_km')))
                : '-',
            'top_match_score' => $activeTab === 'best_match' && $sortedItems->isNotEmpty()
                ? (int) ($sortedItems->first()?->getAttribute('best_match_meta')['score'] ?? 0)
                : null,
        ];
    }

    /**
     * @param  Collection<int, BloodRequest>  $sortedItems
     * @param  array<string, mixed>  $origin
     * @return Collection<int, array<string, mixed>>
     */
    private function buildMapMarkers(Collection $sortedItems, array $origin): Collection
    {
        $gpsCoords = $origin['source'] === 'gps'
            ? ['lat' => $origin['latitude'], 'lng' => $origin['longitude']]
            : [];

        return $sortedItems
            ->filter(fn (BloodRequest $r): bool => isset($r->facility->latitude, $r->facility->longitude))
            ->map(function (BloodRequest $r) use ($gpsCoords): array {
                $meta = (array) ($r->getAttribute('best_match_meta') ?? []);

                return [
                    'id' => $r->id,
                    'code' => $r->request_code,
                    'blood_group' => $r->blood_group_label,
                    'component' => $r->component_type->value,
                    'remaining_bags' => $r->remaining_bags,
                    'urgency' => $r->urgency_level->value,
                    'urgency_label' => $r->urgency_level->label(),
                    'facility_name' => $r->facility->name,
                    'region_name' => (string) ($r->facility->region?->name ?? ''),
                    'latitude' => (float) $r->facility->latitude,
                    'longitude' => (float) $r->facility->longitude,
                    'distance_label' => $r->getAttribute('distance_label'),
                    'travel_minutes' => $r->getAttribute('estimated_minutes'),
                    'match_score' => ! empty($meta['eligible']) ? $meta['score'] : null,
                    'detail_url' => route('discovery.show', ['bloodRequest' => $r->id] + $gpsCoords),
                ];
            })
            ->values();
    }
}

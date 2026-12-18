<?php

namespace App\Services\DonorDiscovery;

use App\Enums\UrgencyLevel;
use App\Models\BloodRequest;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class BestMatchRecommendationService
{
    public const MIN_DONATION_INTERVAL_DAYS = 60;

    private const URGENCY_RANKS = ['critical' => 1, 'urgent' => 2, 'standard' => 3];
    private const URGENCY_POINTS = ['critical' => 23, 'urgent' => 15, 'standard' => 8];

    public function __construct(
        private readonly TransfusionCompatibilityService $compatibilityService
    ) {}

    /**
     * Evaluate whether the current viewer can receive personalized biological & geospatial Best Match recommendations.
     *
     * @return array<string, mixed>
     */
    public function evaluateDonorReadiness(?User $user): array
    {
        if ($user === null) {
            return $this->notReadyPayload('guest', null);
        }
        if (! $user->isDonor()) {
            return $this->notReadyPayload('non_donor', $user->blood_group_label);
        }
        if ($user->blood_type === null || $user->rhesus === null) {
            return $this->notReadyPayload('incomplete_profile', null);
        }

        return array_merge([
            'state' => 'ready',
            'is_ready' => true,
            'blood_group' => $user->blood_group_label,
        ], $this->evaluateCooldown($user));
    }

    /**
     * Compute a transparent rule-based match score (0–100) for a donor against an active BloodRequest.
     *
     * @return array<string, mixed>
     */
    public function scoreRequestForDonor(User $donor, BloodRequest $bloodRequest): array
    {
        $compatMeta = $this->resolveCompatibilityMeta($donor, $bloodRequest);
        if (! ($compatMeta['compatible'] ?? false)) {
            return $this->incompatibleScorePayload();
        }

        [$compatPts, $compatReason] = $this->scoreCompatibility($donor, $bloodRequest, $compatMeta);
        [$clinicalPts, $clinicalReason] = $this->scoreClinicalUrgency($bloodRequest);
        [$proximityPts, $proximityReason] = $this->scoreProximity($donor, $bloodRequest);
        [$scarcityPts, $scarcityReason] = $this->scoreDeadlineAndDeficit($bloodRequest);

        $totalScore = min(100, $compatPts + $clinicalPts + $proximityPts + $scarcityPts);
        $reasons = array_values(array_filter([$compatReason, $clinicalReason, $proximityReason, $scarcityReason]));

        return array_merge(
            ['eligible' => true, 'score' => $totalScore],
            $this->resolveTier($totalScore),
            [
                'breakdown' => [
                    'compatibility' => $compatPts,
                    'clinical' => $clinicalPts,
                    'proximity' => $proximityPts,
                    'scarcity' => $scarcityPts,
                ],
                'reasons' => array_slice($reasons, 0, 4),
            ]
        );
    }

    /**
     * Filter to serologically compatible active requests, attach `best_match_meta`, and rank deterministically.
     *
     * @param  Collection<int, BloodRequest>  $enrichedRequests
     * @return Collection<int, BloodRequest>
     */
    public function rankForDonor(User $donor, Collection $enrichedRequests): Collection
    {
        return $enrichedRequests
            ->map(function (BloodRequest $bloodRequest) use ($donor): BloodRequest {
                $bloodRequest->setAttribute('best_match_meta', $this->scoreRequestForDonor($donor, $bloodRequest));

                return $bloodRequest;
            })
            ->filter(fn (BloodRequest $req): bool => (bool) ($req->getAttribute('best_match_meta')['eligible'] ?? false))
            ->sort(fn (BloodRequest $a, BloodRequest $b): int => $this->compareRankedRequests($a, $b))
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    private function notReadyPayload(string $state, ?string $bloodGroup): array
    {
        return [
            'state' => $state,
            'is_ready' => false,
            'blood_group' => $bloodGroup,
            'cooldown_active' => false,
            'days_since_last_donation' => null,
            'days_until_eligible' => 0,
            'next_eligible_date_label' => null,
            'cooldown_notice' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function evaluateCooldown(User $user): array
    {
        $base = [
            'cooldown_active' => false,
            'days_since_last_donation' => null,
            'days_until_eligible' => 0,
            'next_eligible_date_label' => null,
            'cooldown_notice' => null,
        ];

        if (! $user->last_donated_at instanceof Carbon) {
            return $base;
        }

        $today = Carbon::today();
        $lastDate = $user->last_donated_at->copy()->startOfDay();
        if ($lastDate->gt($today)) {
            return $base;
        }

        $daysSince = (int) $lastDate->diffInDays($today);
        $base['days_since_last_donation'] = $daysSince;

        if ($daysSince < self::MIN_DONATION_INTERVAL_DAYS) {
            $nextLabel = $lastDate->copy()->addDays(self::MIN_DONATION_INTERVAL_DAYS)->translatedFormat('d M Y');
            $base['cooldown_active'] = true;
            $base['days_until_eligible'] = self::MIN_DONATION_INTERVAL_DAYS - $daysSince;
            $base['next_eligible_date_label'] = $nextLabel;
            $base['cooldown_notice'] = sprintf(
                'Catatan medis: riwayat donor terakhir Anda tercatat %d hari lalu. Jeda pemulihan standar adalah %d hari (estimasi layak kembali mulai %s).',
                $daysSince,
                self::MIN_DONATION_INTERVAL_DAYS,
                $nextLabel
            );
        }

        return $base;
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveCompatibilityMeta(User $donor, BloodRequest $bloodRequest): array
    {
        $compatMeta = $bloodRequest->getAttribute('compatibility_meta');
        if (is_array($compatMeta)) {
            return $compatMeta;
        }

        $compatMeta = $this->compatibilityService->evaluateForRequest($donor->blood_type, $donor->rhesus, $bloodRequest);
        $bloodRequest->setAttribute('compatibility_meta', $compatMeta);

        return $compatMeta;
    }

    /**
     * @return array<string, mixed>
     */
    private function incompatibleScorePayload(): array
    {
        return [
            'eligible' => false,
            'score' => 0,
            'tier_key' => 'incompatible',
            'tier_label' => 'Tidak Kompatibel',
            'pill_class' => 'dc-pill-neutral',
            'icon' => 'bi-slash-circle',
            'breakdown' => ['compatibility' => 0, 'clinical' => 0, 'proximity' => 0, 'scarcity' => 0],
            'reasons' => [],
        ];
    }

    /**
     * @param  array<string, mixed>  $compatMeta
     * @return array{0: int, 1: string}
     */
    private function scoreCompatibility(User $donor, BloodRequest $bloodRequest, array $compatMeta): array
    {
        $isExact = (bool) ($compatMeta['exact_match'] ?? false);
        $donorGroup = (string) ($donor->blood_group_label ?? '');
        $compCode = $bloodRequest->component_type->value;

        return [
            $isExact ? 35 : 26,
            $isExact
                ? "Golongan Identik {$donorGroup} ({$compCode})"
                : "Kompatibel {$compCode} ({$donorGroup} → {$bloodRequest->blood_group_label})",
        ];
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function scoreClinicalUrgency(BloodRequest $bloodRequest): array
    {
        $urgencyPts = self::URGENCY_POINTS[$bloodRequest->urgency_level->value] ?? 8;
        $hb = $bloodRequest->hemoglobin_level;
        $hbPts = $this->hemoglobinSeverityPoints($hb);

        $reason = match (true) {
            $bloodRequest->urgency_level === UrgencyLevel::CRITICAL && $hb !== null && $hb < 7.0 => 'Darurat Kritis · Hb '.number_format($hb, 1).' g/dL',
            $bloodRequest->urgency_level === UrgencyLevel::CRITICAL => 'Kasus Darurat Kritis',
            $hb !== null && $hb < 8.0 => 'Anemia Berat (Hb '.number_format($hb, 1).' g/dL)',
            default => 'Prioritas '.$bloodRequest->urgency_level->label(),
        };

        return [min(35, $urgencyPts + $hbPts), $reason];
    }

    private function hemoglobinSeverityPoints(?float $hb): int
    {
        if ($hb === null) {
            return 6;
        }
        if ($hb < 7.0) {
            return 12;
        }
        if ($hb < 8.5) {
            return 8;
        }

        return $hb < 10.0 ? 5 : 3;
    }

    /**
     * @return array{0: int, 1: string|null}
     */
    private function scoreProximity(User $donor, BloodRequest $bloodRequest): array
    {
        /** @var float|null $distanceKm */
        $distanceKm = $bloodRequest->getAttribute('distance_km');
        $distPts = $this->distancePoints($distanceKm);
        $sameRegion = isset($donor->region_id, $bloodRequest->facility->region_id)
            && (int) $donor->region_id === (int) $bloodRequest->facility->region_id;

        $label = (string) ($bloodRequest->getAttribute('distance_label') ?? '');
        $reason = null;
        if ($distanceKm !== null && $distanceKm <= 7.0) {
            $reason = "Faskes Dekat ({$label})";
        } elseif ($sameRegion && $bloodRequest->facility?->region?->name) {
            $reason = 'Satu Wilayah ('.$bloodRequest->facility->region->name.')';
        } elseif ($distanceKm !== null && $label !== '') {
            $reason = "Jarak {$label}";
        }

        return [min(20, $distPts + ($sameRegion ? 3 : 0)), $reason];
    }

    private function distancePoints(?float $distanceKm): int
    {
        if ($distanceKm === null) {
            return 2;
        }
        foreach ([[3.0, 17], [7.0, 14], [15.0, 11], [25.0, 7], [45.0, 4]] as [$limit, $pts]) {
            if ($distanceKm <= $limit) {
                return $pts;
            }
        }

        return 2;
    }

    /**
     * @return array{0: int, 1: string|null}
     */
    private function scoreDeadlineAndDeficit(BloodRequest $bloodRequest): array
    {
        $deadlinePts = 1;
        $reason = null;

        if ($bloodRequest->needed_at !== null) {
            $hours = Carbon::now()->diffInHours($bloodRequest->needed_at, false);
            if ($hours <= 6) {
                $deadlinePts = 6;
                $reason = 'Tenggat Sangat Mendesak (≤ 6 Jam)';
            } elseif ($hours <= 18) {
                $deadlinePts = 4;
                $reason = 'Dibutuhkan ≤ 18 Jam';
            } elseif ($hours <= 36) {
                $deadlinePts = 3;
            }
        }

        $remaining = $bloodRequest->remaining_bags;
        $deficitPts = $remaining >= 3 ? 4 : ($remaining === 2 ? 3 : 2);
        if ($reason === null && $remaining >= 3) {
            $reason = "Defisit {$remaining} Kantong";
        }

        return [min(10, $deadlinePts + $deficitPts), $reason];
    }

    /**
     * @return array{tier_key: string, tier_label: string, pill_class: string, icon: string}
     */
    private function resolveTier(int $totalScore): array
    {
        if ($totalScore >= 85) {
            return ['tier_key' => 'top_priority', 'tier_label' => 'Prioritas Utama', 'pill_class' => 'dc-pill-critical', 'icon' => 'bi-lightning-charge-fill'];
        }
        if ($totalScore >= 70) {
            return ['tier_key' => 'strong_match', 'tier_label' => 'Sangat Direkomendasikan', 'pill_class' => 'dc-pill-success', 'icon' => 'bi-stars'];
        }

        return ['tier_key' => 'compatible_match', 'tier_label' => 'Rekomendasi Kompatibel', 'pill_class' => 'dc-pill-neutral', 'icon' => 'bi-check2-circle'];
    }

    private function compareRankedRequests(BloodRequest $a, BloodRequest $b): int
    {
        return ((int) ($b->getAttribute('best_match_meta')['score'] ?? 0) <=> (int) ($a->getAttribute('best_match_meta')['score'] ?? 0))
            ?: ((self::URGENCY_RANKS[$a->urgency_level->value] ?? 3) <=> (self::URGENCY_RANKS[$b->urgency_level->value] ?? 3))
            ?: (($a->hemoglobin_level ?? 99.0) <=> ($b->hemoglobin_level ?? 99.0))
            ?: (($a->getAttribute('distance_km') ?? 99999.0) <=> ($b->getAttribute('distance_km') ?? 99999.0))
            ?: (($a->needed_at?->getTimestamp() ?? PHP_INT_MAX) <=> ($b->needed_at?->getTimestamp() ?? PHP_INT_MAX));
    }
}

<?php

namespace App\Services\DonorLoyalty;

use App\Enums\BloodComponent;
use App\Models\BloodDonation;
use App\Models\PhysicalExamination;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class DonationHealthLogService
{
    /**
     * Build a verified lifetime donation & pre-donor vital signs health log for a specific donor.
     *
     * @return array<string, mixed>
     */
    public function buildLifetimeLog(User $donor, ?int $year = null, ?string $component = null): array
    {
        $hasDonations = Schema::hasTable('blood_donations') && class_exists(BloodDonation::class);
        $hasExams = Schema::hasTable('physical_examinations') && class_exists(PhysicalExamination::class);

        /** @var Collection<int, BloodDonation> $allDonations */
        $allDonations = $hasDonations
            ? BloodDonation::query()
                ->with(['facility', 'phlebotomist', 'physicalExamination'])
                ->where('donor_id', $donor->id)
                ->latest('collected_at')
                ->get()
            : collect();

        /** @var Collection<int, PhysicalExamination> $allExaminations */
        $allExaminations = $hasExams
            ? PhysicalExamination::query()
                ->with(['facility', 'examiner'])
                ->where('donor_id', $donor->id)
                ->latest('examined_at')
                ->get()
            : collect();

        // Filterable donation list for the main log table
        $filteredDonations = $allDonations;
        if ($year !== null && $year > 2000) {
            $filteredDonations = $filteredDonations->filter(
                fn (BloodDonation $d): bool => $d->collected_at?->year === $year
            )->values();
        }
        if ($component !== null && in_array($component, BloodComponent::values(), true)) {
            $filteredDonations = $filteredDonations->filter(
                fn (BloodDonation $d): bool => $d->component_type?->value === $component
            )->values();
        }

        // Lifetime statistics (unfiltered so donor always sees true lifetime totals)
        $totalDonations = $allDonations->count();
        $totalVolumeMl = (int) $allDonations->sum('volume_ml');
        $totalVolumeLiters = round($totalVolumeMl / 1000, 2);
        $estimatedLivesSaved = $totalDonations * 3;

        $hbValues = $allExaminations
            ->pluck('hemoglobin_level')
            ->filter(fn ($v): bool => $v !== null && (float) $v > 0)
            ->map(fn ($v): float => (float) $v);

        $averageHb = $hbValues->isNotEmpty() ? round($hbValues->avg(), 1) : null;
        $latestExam = $allExaminations->first();

        // Chronological vital signs trend (oldest -> newest, max 12 recent checkups)
        $chronologicalExams = $allExaminations->take(12)->reverse()->values();
        $vitalTrend = [
            'labels' => $chronologicalExams->map(fn (PhysicalExamination $e): string => $e->examined_at->translatedFormat('d M Y'))->all(),
            'hemoglobin' => $chronologicalExams->map(fn (PhysicalExamination $e): float => round((float) $e->hemoglobin_level, 1))->all(),
            'systolic' => $chronologicalExams->map(fn (PhysicalExamination $e): int => (int) $e->systolic_bp)->all(),
            'diastolic' => $chronologicalExams->map(fn (PhysicalExamination $e): int => (int) $e->diastolic_bp)->all(),
        ];

        $availableYears = $allDonations
            ->map(fn (BloodDonation $d): ?int => $d->collected_at?->year)
            ->filter()
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        return [
            'donations' => $filteredDonations,
            'examinations' => $allExaminations,
            'available_years' => $availableYears,
            'summary' => [
                'total_donations' => $totalDonations,
                'total_volume_ml' => $totalVolumeMl,
                'total_volume_liters' => $totalVolumeLiters,
                'estimated_lives_saved' => $estimatedLivesSaved,
                'total_examinations' => $allExaminations->count(),
                'average_hb' => $averageHb,
                'latest_hb' => $latestExam ? round((float) $latestExam->hemoglobin_level, 1) : null,
                'latest_bp_label' => $latestExam?->blood_pressure_label,
                'latest_weight_kg' => $latestExam ? round((float) $latestExam->weight_kg, 1) : ($donor->weight_kg ? (float) $donor->weight_kg : null),
            ],
            'vital_trend' => $vitalTrend,
        ];
    }
}

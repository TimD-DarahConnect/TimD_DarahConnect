<?php

namespace App\Services\ExecutiveAnalytics;

use App\Enums\BloodRequestStatus;
use App\Enums\BloodType;
use App\Enums\PhysicalExaminationStatus;
use App\Enums\Rhesus;
use App\Models\BloodRequest;
use App\Models\DonorBooking;
use App\Models\DonorCommitment;
use App\Models\PhysicalExamination;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OperationalKpiService
{
    /**
     * Compute real-time operational KPI scorecard metrics:
     * 1) Average emergency response & fulfillment turnaround times (in hours)
     * 2) Fulfillment ratio across all 8 ABO/Rhesus blood groups
     * 3) On-site physical & self-screening anamnesis failure rates with top deferral causes
     *
     * @return array<string, mixed>
     */
    public function buildScorecard(?int $facilityId = null, int $days = 90): array
    {
        $days = in_array($days, [30, 90, 180, 365], true) ? $days : 90;
        $since = now()->subDays($days)->startOfDay();

        $hasExams = Schema::hasTable('physical_examinations');
        $hasBast = Schema::hasTable('bast_handovers');
        $hasBookings = Schema::hasTable('donor_bookings');
        $hasCommitments = Schema::hasTable('donor_commitments');

        // 1. Blood Requests in Window
        $requests = BloodRequest::query()
            ->where('created_at', '>=', $since)
            ->whereNotIn('status', [
                BloodRequestStatus::DRAFT->value,
                BloodRequestStatus::CANCELLED->value,
            ])
            ->get([
                'id',
                'facility_id',
                'blood_type',
                'rhesus',
                'bags_needed',
                'bags_fulfilled',
                'status',
                'submitted_at',
                'verified_at',
                'created_at',
                'updated_at',
            ]);

        $requestIds = $requests->pluck('id')->all();

        // Earliest donor commitment timestamp per request
        $firstPledgeByRequest = collect();
        if ($hasCommitments && $requestIds !== []) {
            $firstPledgeByRequest = DonorCommitment::query()
                ->whereIn('blood_request_id', $requestIds)
                ->selectRaw('blood_request_id, MIN(created_at) as first_pledge_at')
                ->groupBy('blood_request_id')
                ->pluck('first_pledge_at', 'blood_request_id');
        }

        // BAST handover counts & earliest handover timestamp per request
        $bastStatsByRequest = collect();
        if ($hasBast && $requestIds !== []) {
            $bastStatsByRequest = DB::table('bast_handovers')
                ->whereIn('blood_request_id', $requestIds)
                ->when($facilityId !== null, fn ($q) => $q->where('facility_id', $facilityId))
                ->selectRaw('blood_request_id, COUNT(*) as handed_bags, MIN(staff_signed_at) as first_handover_at')
                ->groupBy('blood_request_id')
                ->get()
                ->keyBy('blood_request_id');
        }

        // Compute response time durations (hours)
        $verificationHours = [];
        $slaUnder6hCount = 0;
        $firstPledgeHours = [];
        $fulfillmentHours = [];

        foreach ($requests as $req) {
            $submitBase = $req->submitted_at ?? $req->created_at;
            if ($req->verified_at !== null && $submitBase !== null) {
                $hrs = max(0.0, round($submitBase->diffInMinutes($req->verified_at) / 60, 2));
                $verificationHours[] = $hrs;
                if ($hrs <= 6.0) {
                    $slaUnder6hCount++;
                }
            }

            if (isset($firstPledgeByRequest[$req->id])) {
                $pledgeAt = Carbon::parse((string) $firstPledgeByRequest[$req->id]);
                $refStart = $req->verified_at ?? $req->created_at;
                if ($refStart !== null) {
                    $firstPledgeHours[] = max(0.0, round($refStart->diffInMinutes($pledgeAt) / 60, 2));
                }
            }

            $bastRow = $bastStatsByRequest->get($req->id);
            if ($bastRow !== null && ! empty($bastRow->first_handover_at) && $req->created_at !== null) {
                $handoverAt = Carbon::parse((string) $bastRow->first_handover_at);
                $fulfillmentHours[] = max(0.0, round($req->created_at->diffInMinutes($handoverAt) / 60, 2));
            } elseif ($req->status === BloodRequestStatus::FULFILLED && $req->created_at !== null && $req->updated_at !== null) {
                $fulfillmentHours[] = max(0.0, round($req->created_at->diffInMinutes($req->updated_at) / 60, 2));
            }
        }

        $avgVerificationHours = $verificationHours !== [] ? round(array_sum($verificationHours) / count($verificationHours), 1) : null;
        $avgFirstPledgeHours = $firstPledgeHours !== [] ? round(array_sum($firstPledgeHours) / count($firstPledgeHours), 1) : null;
        $avgFulfillmentHours = $fulfillmentHours !== [] ? round(array_sum($fulfillmentHours) / count($fulfillmentHours), 1) : null;
        $slaUnder6hPct = $verificationHours !== []
            ? round(($slaUnder6hCount / count($verificationHours)) * 100, 1)
            : 100.0;

        // 2. ABO / Rhesus Fulfillment Ratios (all 8 blood groups)
        $nonRejectedRequests = $requests->filter(
            fn (BloodRequest $r): bool => $r->status !== BloodRequestStatus::REJECTED
        );

        $aboRows = [];
        $totalNeededAll = 0;
        $totalFulfilledAll = 0;

        foreach (BloodType::cases() as $bt) {
            foreach (Rhesus::cases() as $rh) {
                $group = $bt->value.$rh->value;
                $groupReqs = $nonRejectedRequests->filter(
                    fn (BloodRequest $r): bool => $r->blood_group_label === $group
                );

                $bagsNeeded = (int) $groupReqs->sum('bags_needed');
                $bagsFulfilled = (int) $groupReqs->sum(function (BloodRequest $r) use ($bastStatsByRequest): int {
                    $bastCount = (int) ($bastStatsByRequest->get($r->id)->handed_bags ?? 0);

                    return min((int) $r->bags_needed, max((int) $r->bags_fulfilled, $bastCount));
                });

                $totalNeededAll += $bagsNeeded;
                $totalFulfilledAll += $bagsFulfilled;

                $ratePct = $bagsNeeded > 0 ? round(($bagsFulfilled / $bagsNeeded) * 100, 1) : null;
                $status = match (true) {
                    $ratePct === null => 'Belum Ada Permintaan',
                    $ratePct >= 80.0 => 'Optimal',
                    $ratePct >= 40.0 => 'Perlu Perhatian',
                    default => 'Kritis',
                };

                $aboRows[] = [
                    'group' => $group,
                    'requests_count' => $groupReqs->count(),
                    'bags_needed' => $bagsNeeded,
                    'bags_fulfilled' => $bagsFulfilled,
                    'fulfillment_rate_pct' => $ratePct ?? 0.0,
                    'has_demand' => $bagsNeeded > 0,
                    'status' => $status,
                ];
            }
        }

        $overallFulfillmentPct = $totalNeededAll > 0
            ? round(($totalFulfilledAll / $totalNeededAll) * 100, 1)
            : 0.0;

        // 3. Screening Failure & Deferral Rate (On-Site Physical Exam + Self-Screening Anamnesis)
        $physicalExams = $hasExams
            ? PhysicalExamination::query()
                ->when($facilityId !== null, fn ($q) => $q->forFacility($facilityId))
                ->where('examined_at', '>=', $since)
                ->get(['id', 'eligibility_status', 'deferral_reasons'])
            : collect();

        $physicalTotal = $physicalExams->count();
        $physicalEligible = $physicalExams->filter(
            fn (PhysicalExamination $e): bool => $e->eligibility_status === PhysicalExaminationStatus::ELIGIBLE
        )->count();
        $physicalDeferred = $physicalTotal - $physicalEligible;
        $physicalFailPct = $physicalTotal > 0 ? round(($physicalDeferred / $physicalTotal) * 100, 1) : 0.0;

        $anamnesisBookings = $hasBookings
            ? DonorBooking::query()
                ->whereNotNull('screening_completed_at')
                ->where('screening_completed_at', '>=', $since)
                ->when($facilityId !== null, fn ($q) => $q->whereHas('schedule', fn ($sq) => $sq->where('facility_id', $facilityId)))
                ->get(['id', 'screening_passed', 'screening_summary_note'])
            : collect();

        $anamnesisTotal = $anamnesisBookings->count();
        $anamnesisPassed = $anamnesisBookings->filter(fn (DonorBooking $b): bool => (bool) $b->screening_passed)->count();
        $anamnesisFailed = $anamnesisTotal - $anamnesisPassed;
        $anamnesisFailPct = $anamnesisTotal > 0 ? round(($anamnesisFailed / $anamnesisTotal) * 100, 1) : 0.0;

        $combinedTotal = $physicalTotal + $anamnesisTotal;
        $combinedFailed = $physicalDeferred + $anamnesisFailed;
        $combinedFailPct = $combinedTotal > 0 ? round(($combinedFailed / $combinedTotal) * 100, 1) : 0.0;

        // Categorize top failure / deferral causes
        $reasonBuckets = [];
        foreach ($physicalExams as $exam) {
            if ($exam->eligibility_status === PhysicalExaminationStatus::ELIGIBLE) {
                continue;
            }
            $reasons = is_array($exam->deferral_reasons) ? $exam->deferral_reasons : [];
            if ($reasons === []) {
                $this->incrementReasonBucket($reasonBuckets, 'Evaluasi Medis Loket Lainnya');
                continue;
            }
            foreach ($reasons as $raw) {
                $this->incrementReasonBucket($reasonBuckets, $this->categorizeDeferralReason((string) $raw));
            }
        }

        foreach ($anamnesisBookings as $booking) {
            if ((bool) $booking->screening_passed) {
                continue;
            }
            $note = trim((string) $booking->screening_summary_note);
            $this->incrementReasonBucket(
                $reasonBuckets,
                $note !== '' ? $this->categorizeDeferralReason($note) : 'Gagal Kuesioner Anamnesis Mandiri'
            );
        }

        arsort($reasonBuckets);
        $totalReasonHits = array_sum($reasonBuckets);
        $topFailureReasons = [];
        foreach (array_slice($reasonBuckets, 0, 6, true) as $category => $count) {
            $topFailureReasons[] = [
                'category' => $category,
                'count' => $count,
                'share_pct' => $totalReasonHits > 0 ? round(($count / $totalReasonHits) * 100, 1) : 0.0,
            ];
        }

        $serviceGrade = match (true) {
            $overallFulfillmentPct >= 75.0 && $combinedFailPct <= 25.0 && ($avgVerificationHours === null || $avgVerificationHours <= 4.0) => 'Sangat Baik',
            $overallFulfillmentPct >= 45.0 && $combinedFailPct <= 40.0 => 'Baik',
            default => 'Perlu Evaluasi Mutu',
        };

        return [
            'days' => $days,
            'service_grade' => $serviceGrade,
            'response_metrics' => [
                'avg_verification_hours' => $avgVerificationHours,
                'avg_first_pledge_hours' => $avgFirstPledgeHours,
                'avg_fulfillment_hours' => $avgFulfillmentHours,
                'sla_under_6h_pct' => $slaUnder6hPct,
                'verified_sample' => count($verificationHours),
                'pledge_sample' => count($firstPledgeHours),
                'handover_sample' => count($fulfillmentHours),
            ],
            'abo_fulfillment' => [
                'overall_rate_pct' => $overallFulfillmentPct,
                'total_bags_needed' => $totalNeededAll,
                'total_bags_fulfilled' => $totalFulfilledAll,
                'rows' => $aboRows,
                'chart_labels' => array_column($aboRows, 'group'),
                'chart_rates' => array_column($aboRows, 'fulfillment_rate_pct'),
            ],
            'screening_metrics' => [
                'physical_total' => $physicalTotal,
                'physical_eligible' => $physicalEligible,
                'physical_deferred' => $physicalDeferred,
                'physical_failure_rate_pct' => $physicalFailPct,
                'anamnesis_total' => $anamnesisTotal,
                'anamnesis_passed' => $anamnesisPassed,
                'anamnesis_failed' => $anamnesisFailed,
                'anamnesis_failure_rate_pct' => $anamnesisFailPct,
                'combined_total' => $combinedTotal,
                'combined_failed' => $combinedFailed,
                'combined_failure_rate_pct' => $combinedFailPct,
                'top_failure_reasons' => $topFailureReasons,
            ],
        ];
    }

    /**
     * @param  array<string, int>  $buckets
     */
    private function incrementReasonBucket(array &$buckets, string $category): void
    {
        $buckets[$category] = ($buckets[$category] ?? 0) + 1;
    }

    private function categorizeDeferralReason(string $raw): string
    {
        $lower = mb_strtolower($raw);

        return match (true) {
            str_contains($lower, 'hemoglobin') || str_contains($lower, 'hb') || str_contains($lower, 'anemia') => 'Kadar Hemoglobin (Hb) Di Luar Standar',
            str_contains($lower, 'tensi') || str_contains($lower, 'sistolik') || str_contains($lower, 'diastolik') || str_contains($lower, 'tekanan darah') => 'Tekanan Darah Tidak Memenuhi Ambang',
            str_contains($lower, 'berat badan') || str_contains($lower, 'kg') => 'Berat Badan Di Bawah Minimum (< 45 kg)',
            str_contains($lower, 'suhu') || str_contains($lower, 'demam') => 'Suhu Tubuh / Indikasi Demam',
            str_contains($lower, 'nadi') || str_contains($lower, 'bpm') => 'Denyut Nadi Tidak Stabil',
            str_contains($lower, 'lengan') || str_contains($lower, 'kulit') || str_contains($lower, 'infeksi') => 'Kondisi Kulit Lengan / Risiko Infeksi',
            str_contains($lower, 'obat') || str_contains($lower, 'antibiotik') || str_contains($lower, 'vaksin') => 'Riwayat Konsumsi Obat / Vaksinasi',
            str_contains($lower, 'tidur') || str_contains($lower, 'jeda') || str_contains($lower, '60 hari') => 'Masa Jeda Donor / Kurang Istirahat',
            default => 'Faktor Skrining Klinis Lainnya',
        };
    }
}

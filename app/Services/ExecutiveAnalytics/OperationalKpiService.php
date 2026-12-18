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
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OperationalKpiService
{
    /**
     * Keyword mapping for categorizing deferral & screening failure causes.
     *
     * @var array<string, array<int, string>>
     */
    private const DEFERRAL_CATEGORY_KEYWORDS = [
        'Kadar Hemoglobin (Hb) Di Luar Standar' => ['hemoglobin', 'hb', 'anemia'],
        'Tekanan Darah Tidak Memenuhi Ambang' => ['tensi', 'sistolik', 'diastolik', 'tekanan darah'],
        'Berat Badan Di Bawah Minimum (< 45 kg)' => ['berat badan', 'kg'],
        'Suhu Tubuh / Indikasi Demam' => ['suhu', 'demam'],
        'Denyut Nadi Tidak Stabil' => ['nadi', 'bpm'],
        'Kondisi Kulit Lengan / Risiko Infeksi' => ['lengan', 'kulit', 'infeksi'],
        'Riwayat Konsumsi Obat / Vaksinasi' => ['obat', 'antibiotik', 'vaksin'],
        'Masa Jeda Donor / Kurang Istirahat' => ['tidur', 'jeda', '60 hari'],
    ];

    /**
     * Compute real-time operational KPI scorecard metrics.
     *
     * @return array<string, mixed>
     */
    public function buildScorecard(?int $facilityId = null, int $days = 90): array
    {
        $days = in_array($days, [30, 90, 180, 365], true) ? $days : 90;
        $since = now()->subDays($days)->startOfDay();

        $requests = $this->loadWindowRequests($since);
        $bastStats = $this->loadBastStatsByRequest($requests->pluck('id')->all(), $facilityId);

        $responseMetrics = $this->computeResponseMetrics($requests, $bastStats);
        $aboFulfillment = $this->computeAboFulfillment($requests, $bastStats);
        $screeningMetrics = $this->computeScreeningMetrics($since, $facilityId);

        return [
            'days' => $days,
            'service_grade' => $this->resolveServiceGrade(
                (float) $aboFulfillment['overall_rate_pct'],
                (float) $screeningMetrics['combined_failure_rate_pct'],
                $responseMetrics['avg_verification_hours']
            ),
            'response_metrics' => $responseMetrics,
            'abo_fulfillment' => $aboFulfillment,
            'screening_metrics' => $screeningMetrics,
        ];
    }

    /**
     * @return Collection<int, BloodRequest>
     */
    private function loadWindowRequests(Carbon $since): Collection
    {
        return BloodRequest::query()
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
    }

    /**
     * @param  array<int, int>  $requestIds
     * @return Collection<int, object>
     */
    private function loadBastStatsByRequest(array $requestIds, ?int $facilityId): Collection
    {
        if ($requestIds === [] || ! Schema::hasTable('bast_handovers')) {
            return collect();
        }

        return DB::table('bast_handovers')
            ->whereIn('blood_request_id', $requestIds)
            ->when($facilityId !== null, fn ($q) => $q->where('facility_id', $facilityId))
            ->selectRaw('blood_request_id, COUNT(*) as handed_bags, MIN(staff_signed_at) as first_handover_at')
            ->groupBy('blood_request_id')
            ->get()
            ->keyBy('blood_request_id');
    }

    /**
     * @param  Collection<int, BloodRequest>  $requests
     * @param  Collection<int, object>  $bastStats
     * @return array<string, mixed>
     */
    private function computeResponseMetrics(Collection $requests, Collection $bastStats): array
    {
        $requestIds = $requests->pluck('id')->all();
        $firstPledges = ($requestIds !== [] && Schema::hasTable('donor_commitments'))
            ? DonorCommitment::query()
                ->whereIn('blood_request_id', $requestIds)
                ->selectRaw('blood_request_id, MIN(created_at) as first_pledge_at')
                ->groupBy('blood_request_id')
                ->pluck('first_pledge_at', 'blood_request_id')
            : collect();

        $verifHours = [];
        $slaUnder6h = 0;
        $pledgeHours = [];
        $fulfillHours = [];

        foreach ($requests as $req) {
            $verif = $this->hoursBetween($req->submitted_at ?? $req->created_at, $req->verified_at);
            if ($verif !== null) {
                $verifHours[] = $verif;
                $slaUnder6h += $verif <= 6.0 ? 1 : 0;
            }

            if (isset($firstPledges[$req->id])) {
                $pledgeHrs = $this->hoursBetween($req->verified_at ?? $req->created_at, Carbon::parse((string) $firstPledges[$req->id]));
                if ($pledgeHrs !== null) {
                    $pledgeHours[] = $pledgeHrs;
                }
            }

            $handoverHrs = $this->resolveFulfillmentHours($req, $bastStats->get($req->id));
            if ($handoverHrs !== null) {
                $fulfillHours[] = $handoverHrs;
            }
        }

        return [
            'avg_verification_hours' => $this->averageOrNull($verifHours),
            'avg_first_pledge_hours' => $this->averageOrNull($pledgeHours),
            'avg_fulfillment_hours' => $this->averageOrNull($fulfillHours),
            'sla_under_6h_pct' => $verifHours !== [] ? round(($slaUnder6h / count($verifHours)) * 100, 1) : 100.0,
            'verified_sample' => count($verifHours),
            'pledge_sample' => count($pledgeHours),
            'handover_sample' => count($fulfillHours),
        ];
    }

    private function hoursBetween(?Carbon $start, ?Carbon $end): ?float
    {
        if ($start === null || $end === null) {
            return null;
        }

        return max(0.0, round($start->diffInMinutes($end) / 60, 2));
    }

    private function resolveFulfillmentHours(BloodRequest $req, ?object $bastRow): ?float
    {
        if ($bastRow !== null && ! empty($bastRow->first_handover_at)) {
            return $this->hoursBetween($req->created_at, Carbon::parse((string) $bastRow->first_handover_at));
        }

        if ($req->status === BloodRequestStatus::FULFILLED) {
            return $this->hoursBetween($req->created_at, $req->updated_at);
        }

        return null;
    }

    /**
     * @param  array<int, float>  $values
     */
    private function averageOrNull(array $values): ?float
    {
        return $values !== [] ? round(array_sum($values) / count($values), 1) : null;
    }

    /**
     * @param  Collection<int, BloodRequest>  $requests
     * @param  Collection<int, object>  $bastStats
     * @return array<string, mixed>
     */
    private function computeAboFulfillment(Collection $requests, Collection $bastStats): array
    {
        $validReqs = $requests->filter(fn (BloodRequest $r): bool => $r->status !== BloodRequestStatus::REJECTED);
        $aboRows = [];
        $totalNeeded = 0;
        $totalFulfilled = 0;

        foreach (BloodType::cases() as $bt) {
            foreach (Rhesus::cases() as $rh) {
                $group = $bt->value.$rh->value;
                $row = $this->buildAboGroupRow($group, $validReqs, $bastStats);
                $totalNeeded += $row['bags_needed'];
                $totalFulfilled += $row['bags_fulfilled'];
                $aboRows[] = $row;
            }
        }

        return [
            'overall_rate_pct' => $totalNeeded > 0 ? round(($totalFulfilled / $totalNeeded) * 100, 1) : 0.0,
            'total_bags_needed' => $totalNeeded,
            'total_bags_fulfilled' => $totalFulfilled,
            'rows' => $aboRows,
            'chart_labels' => array_column($aboRows, 'group'),
            'chart_rates' => array_column($aboRows, 'fulfillment_rate_pct'),
        ];
    }

    /**
     * @param  Collection<int, BloodRequest>  $validReqs
     * @param  Collection<int, object>  $bastStats
     * @return array<string, mixed>
     */
    private function buildAboGroupRow(string $group, Collection $validReqs, Collection $bastStats): array
    {
        $groupReqs = $validReqs->filter(fn (BloodRequest $r): bool => $r->blood_group_label === $group);
        $bagsNeeded = (int) $groupReqs->sum('bags_needed');
        $bagsFulfilled = (int) $groupReqs->sum(function (BloodRequest $r) use ($bastStats): int {
            $bastCount = (int) ($bastStats->get($r->id)->handed_bags ?? 0);

            return min((int) $r->bags_needed, max((int) $r->bags_fulfilled, $bastCount));
        });

        $ratePct = $bagsNeeded > 0 ? round(($bagsFulfilled / $bagsNeeded) * 100, 1) : null;
        $status = match (true) {
            $ratePct === null => 'Belum Ada Permintaan',
            $ratePct >= 80.0 => 'Optimal',
            $ratePct >= 40.0 => 'Perlu Perhatian',
            default => 'Kritis',
        };

        return [
            'group' => $group,
            'requests_count' => $groupReqs->count(),
            'bags_needed' => $bagsNeeded,
            'bags_fulfilled' => $bagsFulfilled,
            'fulfillment_rate_pct' => $ratePct ?? 0.0,
            'has_demand' => $bagsNeeded > 0,
            'status' => $status,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function computeScreeningMetrics(Carbon $since, ?int $facilityId): array
    {
        $physicalExams = Schema::hasTable('physical_examinations')
            ? PhysicalExamination::query()
                ->when($facilityId !== null, fn ($q) => $q->forFacility($facilityId))
                ->where('examined_at', '>=', $since)
                ->get(['id', 'eligibility_status', 'deferral_reasons'])
            : collect();

        $bookings = Schema::hasTable('donor_bookings')
            ? DonorBooking::query()
                ->whereNotNull('screening_completed_at')
                ->where('screening_completed_at', '>=', $since)
                ->when($facilityId !== null, fn ($q) => $q->whereHas('schedule', fn ($sq) => $sq->where('facility_id', $facilityId)))
                ->get(['id', 'screening_passed', 'screening_summary_note'])
            : collect();

        $physTotal = $physicalExams->count();
        $physElig = $physicalExams->filter(fn (PhysicalExamination $e): bool => $e->eligibility_status === PhysicalExaminationStatus::ELIGIBLE)->count();
        $physDef = $physTotal - $physElig;

        $anamTotal = $bookings->count();
        $anamPass = $bookings->filter(fn (DonorBooking $b): bool => (bool) $b->screening_passed)->count();
        $anamFail = $anamTotal - $anamPass;

        $combTotal = $physTotal + $anamTotal;
        $combFail = $physDef + $anamFail;

        return [
            'physical_total' => $physTotal,
            'physical_eligible' => $physElig,
            'physical_deferred' => $physDef,
            'physical_failure_rate_pct' => $physTotal > 0 ? round(($physDef / $physTotal) * 100, 1) : 0.0,
            'anamnesis_total' => $anamTotal,
            'anamnesis_passed' => $anamPass,
            'anamnesis_failed' => $anamFail,
            'anamnesis_failure_rate_pct' => $anamTotal > 0 ? round(($anamFail / $anamTotal) * 100, 1) : 0.0,
            'combined_total' => $combTotal,
            'combined_failed' => $combFail,
            'combined_failure_rate_pct' => $combTotal > 0 ? round(($combFail / $combTotal) * 100, 1) : 0.0,
            'top_failure_reasons' => $this->collectTopFailureReasons($physicalExams, $bookings),
        ];
    }

    /**
     * @param  Collection<int, PhysicalExamination>  $physicalExams
     * @param  Collection<int, DonorBooking>  $bookings
     * @return array<int, array{category: string, count: int, share_pct: float}>
     */
    private function collectTopFailureReasons(Collection $physicalExams, Collection $bookings): array
    {
        $buckets = [];

        foreach ($physicalExams as $exam) {
            if ($exam->eligibility_status === PhysicalExaminationStatus::ELIGIBLE) {
                continue;
            }
            $reasons = is_array($exam->deferral_reasons) && $exam->deferral_reasons !== []
                ? array_map(fn ($r): string => $this->categorizeDeferralReason((string) $r), $exam->deferral_reasons)
                : ['Evaluasi Medis Loket Lainnya'];

            foreach ($reasons as $cat) {
                $buckets[$cat] = ($buckets[$cat] ?? 0) + 1;
            }
        }

        foreach ($bookings as $booking) {
            if (! (bool) $booking->screening_passed) {
                $note = trim((string) $booking->screening_summary_note);
                $cat = $note !== '' ? $this->categorizeDeferralReason($note) : 'Gagal Kuesioner Anamnesis Mandiri';
                $buckets[$cat] = ($buckets[$cat] ?? 0) + 1;
            }
        }

        arsort($buckets);
        $totalHits = array_sum($buckets);
        $top = [];
        foreach (array_slice($buckets, 0, 6, true) as $category => $count) {
            $top[] = [
                'category' => $category,
                'count' => $count,
                'share_pct' => $totalHits > 0 ? round(($count / $totalHits) * 100, 1) : 0.0,
            ];
        }

        return $top;
    }

    private function categorizeDeferralReason(string $raw): string
    {
        $lower = mb_strtolower($raw);
        foreach (self::DEFERRAL_CATEGORY_KEYWORDS as $category => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($lower, $keyword)) {
                    return $category;
                }
            }
        }

        return 'Faktor Skrining Klinis Lainnya';
    }

    private function resolveServiceGrade(float $fulfillmentPct, float $failPct, ?float $avgVerifHours): string
    {
        if ($fulfillmentPct >= 75.0 && $failPct <= 25.0 && ($avgVerifHours === null || $avgVerifHours <= 4.0)) {
            return 'Sangat Baik';
        }

        return ($fulfillmentPct >= 45.0 && $failPct <= 40.0) ? 'Baik' : 'Perlu Evaluasi Mutu';
    }
}

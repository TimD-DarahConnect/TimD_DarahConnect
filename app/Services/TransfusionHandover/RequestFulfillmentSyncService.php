<?php

namespace App\Services\TransfusionHandover;

use App\Enums\BloodRequestStatus;
use App\Models\BastHandover;
use App\Models\BloodRequest;
use App\Models\CrossmatchTest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RequestFulfillmentSyncService
{
    /**
     * Synchronize a single blood request's bags_fulfilled count from issued BAST handovers
     * and automatically close the request as FULFILLED (target met) or EXPIRED (past expires_at).
     *
     * @return array<string, mixed>
     */
    public function syncRequestFulfillment(BloodRequest $bloodRequest): array
    {
        return DB::transaction(function () use ($bloodRequest): array {
            /** @var BloodRequest $locked */
            $locked = BloodRequest::query()
                ->whereKey($bloodRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            $previousStatus = $locked->status;
            $previousFulfilled = (int) $locked->bags_fulfilled;

            $bastCount = Schema::hasTable('bast_handovers')
                ? BastHandover::where('blood_request_id', $locked->id)->count()
                : 0;

            $syncedFulfilled = min(
                (int) $locked->bags_needed,
                max($previousFulfilled, $bastCount)
            );

            $newStatus = $previousStatus;
            $autoClosedReason = null;

            if ($previousStatus === BloodRequestStatus::ACTIVE) {
                if ($syncedFulfilled >= (int) $locked->bags_needed && (int) $locked->bags_needed > 0) {
                    $newStatus = BloodRequestStatus::FULFILLED;
                    $autoClosedReason = 'fulfilled';
                } elseif ($locked->expires_at !== null && $locked->expires_at->isPast()) {
                    $newStatus = BloodRequestStatus::EXPIRED;
                    $autoClosedReason = 'expired';
                }
            }

            if ($syncedFulfilled !== $previousFulfilled || $newStatus !== $previousStatus) {
                $locked->update([
                    'bags_fulfilled' => $syncedFulfilled,
                    'status' => $newStatus,
                ]);
            }

            $stage = match (true) {
                $syncedFulfilled >= (int) $locked->bags_needed && (int) $locked->bags_needed > 0 => 'full',
                $syncedFulfilled > 0 => 'partial',
                default => 'unfulfilled',
            };

            return [
                'request_id' => $locked->id,
                'request_code' => $locked->request_code,
                'previous_status' => $previousStatus->value,
                'new_status' => $newStatus->value,
                'previous_fulfilled' => $previousFulfilled,
                'new_fulfilled' => $syncedFulfilled,
                'bags_needed' => (int) $locked->bags_needed,
                'stage' => $stage,
                'auto_closed' => $autoClosedReason,
            ];
        });
    }

    /**
     * Sweep all active blood requests (optionally scoped by facility) to synchronize BAST counts
     * and auto-close fulfilled or overdue expired requests.
     *
     * @return array{evaluated: int, updated_partial: int, auto_closed_fulfilled: int, auto_closed_expired: int}
     */
    public function sweepActiveRequests(?int $facilityId = null): array
    {
        $activeRequests = BloodRequest::query()
            ->where('status', BloodRequestStatus::ACTIVE->value)
            ->when($facilityId !== null, fn ($q) => $q->where('facility_id', $facilityId))
            ->get();

        $summary = [
            'evaluated' => $activeRequests->count(),
            'updated_partial' => 0,
            'auto_closed_fulfilled' => 0,
            'auto_closed_expired' => 0,
        ];

        foreach ($activeRequests as $req) {
            $result = $this->syncRequestFulfillment($req);

            if ($result['auto_closed'] === 'fulfilled') {
                $summary['auto_closed_fulfilled']++;
            } elseif ($result['auto_closed'] === 'expired') {
                $summary['auto_closed_expired']++;
            } elseif ($result['new_fulfilled'] > $result['previous_fulfilled'] && $result['stage'] === 'partial') {
                $summary['updated_partial']++;
            }
        }

        return $summary;
    }

    /**
     * Build a structured progress & lifecycle timeline for a blood request.
     *
     * @return array<string, mixed>
     */
    public function buildFulfillmentTimeline(BloodRequest $bloodRequest): array
    {
        $bloodRequest->loadMissing(['facility', 'requester']);

        $handovers = Schema::hasTable('bast_handovers')
            ? BastHandover::with(['bloodUnit', 'staff', 'facility'])
                ->where('blood_request_id', $bloodRequest->id)
                ->orderBy('staff_signed_at')
                ->get()
            : collect();

        $crossmatches = Schema::hasTable('crossmatch_tests')
            ? CrossmatchTest::with(['bloodUnit', 'tester'])
                ->where('blood_request_id', $bloodRequest->id)
                ->orderBy('tested_at')
                ->get()
            : collect();

        $bagsNeeded = max(1, (int) $bloodRequest->bags_needed);
        $bagsFulfilled = min($bagsNeeded, max((int) $bloodRequest->bags_fulfilled, $handovers->count()));
        $remainingBags = max(0, $bagsNeeded - $bagsFulfilled);
        $progressPct = round(($bagsFulfilled / $bagsNeeded) * 100, 1);

        $stage = match (true) {
            $bagsFulfilled >= $bagsNeeded => 'full',
            $bagsFulfilled > 0 => 'partial',
            default => 'unfulfilled',
        };

        $stageLabel = match ($stage) {
            'full' => 'Terpenuhi Penuh',
            'partial' => "Terpenuhi Parsial ({$bagsFulfilled}/{$bagsNeeded} Kantong)",
            default => 'Belum Ada Kantong Diserahkan',
        };

        $stagePillClass = match ($stage) {
            'full' => 'dc-pill-success',
            'partial' => 'dc-pill-warning',
            default => 'dc-pill-neutral',
        };

        $isOverdue = $bloodRequest->status === BloodRequestStatus::ACTIVE
            && $bloodRequest->expires_at !== null
            && $bloodRequest->expires_at->isPast();

        $milestones = [];
        $milestones[] = [
            'title' => 'Permohonan Darah Diajukan',
            'timestamp' => $bloodRequest->submitted_at ?? $bloodRequest->created_at,
            'detail' => "Target kebutuhan {$bagsNeeded} kantong {$bloodRequest->blood_group_label} ({$bloodRequest->component_type->value}).",
            'done' => true,
            'tone' => 'success',
        ];

        $milestones[] = [
            'title' => 'Verifikasi Medis UDD PMI',
            'timestamp' => $bloodRequest->verified_at,
            'detail' => $bloodRequest->verified_at
                ? 'Diverifikasi sah dan dipublikasikan ke jejaring pendonor.'
                : 'Menunggu verifikasi berkas rujukan dokter.',
            'done' => $bloodRequest->verified_at !== null,
            'tone' => $bloodRequest->verified_at !== null ? 'success' : 'neutral',
        ];

        $compatibleCount = $crossmatches->filter(fn (CrossmatchTest $x): bool => $x->isCompatible())->count();
        $milestones[] = [
            'title' => 'Uji Silang Serasi (Crossmatch)',
            'timestamp' => $crossmatches->last()?->tested_at,
            'detail' => $compatibleCount > 0
                ? "{$compatibleCount} kantong dinyatakan KOMPATIBEL dari {$crossmatches->count()} uji serologi."
                : 'Belum ada kantong yang dinyatakan kompatibel pada laboratorium BDRS.',
            'done' => $compatibleCount > 0,
            'tone' => $compatibleCount > 0 ? 'success' : 'neutral',
        ];

        foreach ($handovers as $idx => $bast) {
            $seq = $idx + 1;
            $milestones[] = [
                'title' => "Serah Terima BAST Kantong #{$seq} ({$bast->bast_number})",
                'timestamp' => $bast->staff_signed_at,
                'detail' => "Kantong {$bast->bloodUnit?->bag_barcode} diterima oleh {$bast->recipient_name} — Status: {$bast->status->label()}.",
                'done' => true,
                'tone' => $bast->isSignedCompleted() ? 'success' : 'warning',
            ];
        }

        $isClosed = in_array($bloodRequest->status, [
            BloodRequestStatus::FULFILLED,
            BloodRequestStatus::EXPIRED,
            BloodRequestStatus::CANCELLED,
            BloodRequestStatus::REJECTED,
        ], true);

        $milestones[] = [
            'title' => match ($bloodRequest->status) {
                BloodRequestStatus::FULFILLED => 'Siklus Permohonan Ditutup Otomatis (Terpenuhi Penuh)',
                BloodRequestStatus::EXPIRED => 'Siklus Permohonan Ditutup Otomatis (Masa Aktif Kedaluwarsa)',
                BloodRequestStatus::CANCELLED => 'Permohonan Dibatalkan Pemohon',
                BloodRequestStatus::REJECTED => 'Permohonan Ditolak Medis',
                default => 'Penutupan Siklus Permohonan',
            },
            'timestamp' => $isClosed ? $bloodRequest->updated_at : $bloodRequest->expires_at,
            'detail' => match ($bloodRequest->status) {
                BloodRequestStatus::FULFILLED => "Seluruh {$bagsNeeded} kantong telah diserahterimakan melalui BAST resmi.",
                BloodRequestStatus::EXPIRED => "Melewati batas waktu aktif dengan pemenuhan akhir {$bagsFulfilled}/{$bagsNeeded} kantong.",
                default => $remainingBags > 0
                    ? "Menunggu {$remainingBags} kantong lagi untuk penutupan otomatis."
                    : 'Target kantong terpenuhi — siap disinkronkan ke status Fulfilled.',
            },
            'done' => $isClosed,
            'tone' => match ($bloodRequest->status) {
                BloodRequestStatus::FULFILLED => 'success',
                BloodRequestStatus::EXPIRED, BloodRequestStatus::CANCELLED, BloodRequestStatus::REJECTED => 'danger',
                default => 'neutral',
            },
        ];

        return [
            'bags_needed' => $bagsNeeded,
            'bags_fulfilled' => $bagsFulfilled,
            'remaining_bags' => $remainingBags,
            'progress_pct' => $progressPct,
            'stage' => $stage,
            'stage_label' => $stageLabel,
            'stage_pill_class' => $stagePillClass,
            'is_overdue' => $isOverdue,
            'handovers' => $handovers,
            'crossmatches' => $crossmatches,
            'milestones' => $milestones,
        ];
    }
}

<?php

namespace App\Services\DonorCommitment;

use App\Enums\BloodComponent;
use App\Enums\BloodRequestStatus;
use App\Enums\DonorCommitmentStatus;
use App\Models\BloodRequest;
use App\Models\DonorCommitment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DonorCommitmentWorkflowService
{
    private const STATUS_PRIORITY_SQL = "CASE status WHEN 'arrived' THEN 1 WHEN 'committed' THEN 2 ELSE 3 END ASC";

    /**
     * @return array<string, mixed>
     */
    public function buildIndexData(User $user): array
    {
        return $user->isSeeker()
            ? $this->buildSeekerIndexData($user)
            : $this->buildDonorIndexData($user);
    }

    /**
     * @return array<string, mixed>
     */
    public function prepareCreateData(User $user, BloodRequest $bloodRequest): array
    {
        if (! $bloodRequest->acceptsNewPledges()) {
            abort(404, 'Permohonan darah ini sudah tidak membuka komitmen relawan baru.');
        }

        $existing = DonorCommitment::query()
            ->forDonor($user->id)
            ->where('blood_request_id', $bloodRequest->id)
            ->activeCommitment()
            ->first();

        if ($existing) {
            return ['existing' => $existing];
        }

        $bloodRequest->load(['facility.region']);

        return [
            'existing' => null,
            'view_data' => [
                'bloodRequest' => $bloodRequest,
                'activePledgesCount' => $this->countActivePledges($bloodRequest->id),
                'activeOtherCommitment' => DonorCommitment::with('bloodRequest')->forDonor($user->id)->activeCommitment()->first(),
                'compatibility' => $this->evaluateDonorCompatibility($user, $bloodRequest),
                'defaultEta' => now()->addMinutes(90)->format('Y-m-d\TH:i'),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{ok: bool, error_field?: string, error_message?: string, warning?: string, commitment?: DonorCommitment}
     */
    public function createPledge(User $user, BloodRequest $bloodRequest, array $validated): array
    {
        $compatibility = $this->evaluateDonorCompatibility($user, $bloodRequest);
        if (! $compatibility['compatible']) {
            return ['ok' => false, 'error_field' => 'compatibility', 'error_message' => $compatibility['reason']];
        }

        $eta = Carbon::parse((string) $validated['estimated_arrival_at']);
        if ($bloodRequest->expires_at !== null && $eta->greaterThan($bloodRequest->expires_at)) {
            $deadline = $bloodRequest->expires_at->translatedFormat('d M Y, H:i');

            return [
                'ok' => false,
                'error_field' => 'estimated_arrival_at',
                'error_message' => "Estimasi kehadiran tidak boleh melewati masa aktif permohonan ({$deadline} WIB).",
            ];
        }

        $commitment = $this->persistAtomicPledge($user, $bloodRequest, $eta, $validated['pledge_notes'] ?? null);
        if (! $commitment) {
            return [
                'ok' => false,
                'warning' => 'Komitmen belum dapat diproses karena Anda masih memiliki komitmen aktif lain atau kuota relawan siaga pada kasus ini sudah mencukupi.',
            ];
        }

        return ['ok' => true, 'commitment' => $commitment];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildShowData(User $user, DonorCommitment $commitment): array
    {
        $commitment->load(['donor', 'bloodRequest.facility.region']);

        $isOwnerDonor = $user->isDonor() && (int) $commitment->donor_id === (int) $user->id;
        $isOwnerSeeker = $user->isSeeker() && (int) $commitment->bloodRequest?->requester_id === (int) $user->id;
        $isMedicalStaff = $user->hasRole('petugas_udd', 'petugas_rs', 'admin');

        if (! $isOwnerDonor && ! $isOwnerSeeker && ! $isMedicalStaff) {
            abort(403, 'Anda tidak memiliki akses terhadap rincian komitmen donor ini.');
        }

        return [
            'commitment' => $commitment,
            'bloodRequest' => $commitment->bloodRequest,
            'isOwnerDonor' => $isOwnerDonor,
            'isOwnerSeeker' => $isOwnerSeeker,
            'activePledgesCount' => $this->countActivePledges($commitment->blood_request_id),
        ];
    }

    /**
     * @return array{flash_type: string, message: string}
     */
    public function confirmArrival(User $user, DonorCommitment $commitment): array
    {
        if (! $user->isDonor() || (int) $commitment->donor_id !== (int) $user->id) {
            abort(403, 'Anda hanya dapat mengonfirmasi kehadiran pada komitmen donor milik Anda sendiri.');
        }

        return DB::transaction(function () use ($commitment): array {
            $locked = DonorCommitment::query()->whereKey($commitment->id)->lockForUpdate()->firstOrFail();
            $parent = BloodRequest::query()->whereKey($locked->blood_request_id)->lockForUpdate()->first();

            if ($parent && $parent->status === BloodRequestStatus::CANCELLED) {
                return ['flash_type' => 'warning', 'message' => 'Permohonan darah terkait telah dibatalkan oleh pemohon sehingga konfirmasi kehadiran dihentikan.'];
            }

            if ($locked->status === DonorCommitmentStatus::ARRIVED) {
                return ['flash_type' => 'status', 'message' => "Kehadiran Anda di faskes untuk komitmen {$locked->pledge_code} sudah tercatat sebelumnya."];
            }

            if (! $locked->canConfirmArrival()) {
                return ['flash_type' => 'warning', 'message' => "Status komitmen {$locked->pledge_code} saat ini adalah \"{$locked->status->label()}\" sehingga kehadiran tidak dapat dikonfirmasi."];
            }

            $locked->update(['status' => DonorCommitmentStatus::ARRIVED->value, 'arrived_at' => now()]);

            return [
                'flash_type' => 'success',
                'message' => "Kehadiran Anda di fasilitas kesehatan telah dikonfirmasi! Silakan sebutkan token verifikasi {$commitment->coordination_code} di loket BDRS / UDD.",
            ];
        });
    }

    /**
     * @return array{flash_type: string, message: string}
     */
    public function cancelCommitment(DonorCommitment $commitment, string $reason): array
    {
        return DB::transaction(function () use ($commitment, $reason): array {
            $locked = DonorCommitment::query()->whereKey($commitment->id)->lockForUpdate()->firstOrFail();

            if (! $locked->canBeCancelledByDonor()) {
                return ['flash_type' => 'warning', 'message' => "Komitmen {$locked->pledge_code} sudah berstatus \"{$locked->status->label()}\" sehingga tidak dapat dibatalkan kembali."];
            }

            $locked->update([
                'status' => DonorCommitmentStatus::CANCELLED->value,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);

            return [
                'flash_type' => 'success',
                'message' => "Komitmen donor ({$commitment->pledge_code}) telah dibatalkan secara resmi. Kuota relawan siaga pada kasus ini kini terbuka kembali bagi pendonor lain.",
            ];
        });
    }

    /**
     * @return array{compatible: bool, label: string, reason: string}
     */
    public function evaluateDonorCompatibility(User $donor, BloodRequest $bloodRequest): array
    {
        if (! $donor->blood_type || ! $donor->rhesus) {
            return [
                'compatible' => false,
                'label' => 'Golongan Darah Profil Belum Lengkap',
                'reason' => 'Lengkapi golongan darah ABO dan Rhesus pada akun Pendonor Anda sebelum menyatakan komitmen donor.',
            ];
        }

        $donorAbo = $donor->blood_type->value;
        $donorRh = $donor->rhesus->value;
        $recipientAbo = $bloodRequest->blood_type->value;
        $recipientRh = $bloodRequest->rhesus->value;
        $component = $bloodRequest->component_type;

        $aboCompatible = $this->isAboCompatible($component, $donorAbo, $recipientAbo);
        $rhCompatible = $component === BloodComponent::FFP || $donorRh === '-' || $recipientRh === '+';

        if (! $aboCompatible || ! $rhCompatible) {
            return [
                'compatible' => false,
                'label' => 'Tidak Kompatibel Secara Aturan Transfusi',
                'reason' => "Golongan darah Anda ({$donorAbo}{$donorRh}) tidak sesuai dengan aturan kompatibilitas komponen {$component->value} untuk pasien golongan {$recipientAbo}{$recipientRh}.",
            ];
        }

        $isExact = $donorAbo === $recipientAbo && $donorRh === $recipientRh;

        return [
            'compatible' => true,
            'label' => $isExact
                ? "Golongan Identik ({$donorAbo}{$donorRh} -> {$recipientAbo}{$recipientRh})"
                : "Kompatibel Medis ({$donorAbo}{$donorRh} -> {$recipientAbo}{$recipientRh} untuk {$component->value})",
            'reason' => 'Profil golongan darah Anda memenuhi syarat kompatibilitas komponen yang dibutuhkan pasien.',
        ];
    }

    private function persistAtomicPledge(User $user, BloodRequest $bloodRequest, Carbon $eta, mixed $notes): ?DonorCommitment
    {
        return DB::transaction(function () use ($bloodRequest, $user, $eta, $notes): ?DonorCommitment {
            $locked = BloodRequest::query()->whereKey($bloodRequest->id)->lockForUpdate()->firstOrFail();

            if (! $locked->acceptsNewPledges()) {
                return null;
            }

            if (DonorCommitment::query()->forDonor($user->id)->activeCommitment()->lockForUpdate()->exists()) {
                return null;
            }

            if ($this->countActivePledges($locked->id) >= $locked->remaining_bags + 2) {
                return null;
            }

            return DonorCommitment::create([
                'blood_request_id' => $locked->id,
                'donor_id' => $user->id,
                'status' => DonorCommitmentStatus::COMMITTED->value,
                'bags_pledged' => 1,
                'estimated_arrival_at' => $eta,
                'health_readiness_confirmed' => true,
                'pledge_notes' => $notes,
                'meeting_point' => 'Instalasi Bank Darah Rumah Sakit (BDRS) / Ruang Donor Terkait',
            ]);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSeekerIndexData(User $user): array
    {
        $forRequester = fn ($q) => $q->where('requester_id', $user->id);
        $incoming = DonorCommitment::with(['donor', 'bloodRequest.facility'])
            ->whereHas('bloodRequest', $forRequester)
            ->orderByRaw(self::STATUS_PRIORITY_SQL)
            ->orderBy('estimated_arrival_at')
            ->paginate(10);

        return [
            'mode' => 'seeker',
            'commitments' => $incoming,
            'summary' => [
                'active_incoming' => DonorCommitment::query()->activeCommitment()->whereHas('bloodRequest', $forRequester)->count(),
                'arrived_count' => DonorCommitment::query()->where('status', DonorCommitmentStatus::ARRIVED->value)->whereHas('bloodRequest', $forRequester)->count(),
                'total_incoming' => $incoming->total(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildDonorIndexData(User $user): array
    {
        $commitments = DonorCommitment::with(['bloodRequest.facility.region'])
            ->forDonor($user->id)
            ->orderByRaw(self::STATUS_PRIORITY_SQL)
            ->orderByDesc('created_at')
            ->paginate(10);

        $active = DonorCommitment::with(['bloodRequest.facility.region'])->forDonor($user->id)->activeCommitment()->first();

        return [
            'mode' => 'donor',
            'commitments' => $commitments,
            'activeCommitment' => $active,
            'summary' => [
                'active_count' => $active ? 1 : 0,
                'completed_count' => DonorCommitment::forDonor($user->id)->where('status', DonorCommitmentStatus::COMPLETED->value)->count(),
                'total_pledges' => $commitments->total(),
            ],
        ];
    }

    private function countActivePledges(int $bloodRequestId): int
    {
        return DonorCommitment::query()->where('blood_request_id', $bloodRequestId)->activeCommitment()->count();
    }

    private function isAboCompatible(BloodComponent $component, string $donorAbo, string $recipientAbo): bool
    {
        if ($component === BloodComponent::WB) {
            return $donorAbo === $recipientAbo;
        }

        $matrix = $component === BloodComponent::FFP
            ? ['AB' => ['A', 'B', 'AB', 'O'], 'A' => ['A', 'O'], 'B' => ['B', 'O'], 'O' => ['O']]
            : ['O' => ['A', 'B', 'AB', 'O'], 'A' => ['A', 'AB'], 'B' => ['B', 'AB'], 'AB' => ['AB']];

        return in_array($recipientAbo, $matrix[$donorAbo] ?? [], true);
    }
}

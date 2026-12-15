<?php

namespace App\Services\BloodInventory;

use App\Enums\BloodUnitStatus;
use App\Enums\InventoryMutationType;
use App\Models\BloodUnit;
use App\Models\InventoryMutation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryMutationService
{
    /**
     * Execute an atomic, row-locked stock mutation on a blood unit and append an immutable ledger entry.
     *
     * @param  array<string, mixed>  $payload
     */
    public function recordMutation(int $bloodUnitId, User $staff, array $payload): InventoryMutation
    {
        $mutationType = InventoryMutationType::from((string) $payload['mutation_type']);

        return DB::transaction(function () use ($bloodUnitId, $staff, $payload, $mutationType): InventoryMutation {
            /** @var BloodUnit $unit */
            $unit = BloodUnit::query()
                ->whereKey($bloodUnitId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($staff->isUddStaff() && $staff->facility_id && $unit->facility_id !== $staff->facility_id) {
                abort(403, 'Anda hanya dapat mencatat mutasi untuk kantong stok milik fasilitas UDD Anda.');
            }

            $currentStatus = $unit->status;
            $this->assertValidTransition($unit, $currentStatus, $mutationType);

            $targetStatus = $mutationType->targetUnitStatus();
            $unit->status = $targetStatus;
            $unit->save();

            return InventoryMutation::create([
                'blood_unit_id' => $unit->id,
                'facility_id' => $unit->facility_id,
                'performed_by' => $staff->id,
                'mutation_type' => $mutationType,
                'previous_status' => $currentStatus,
                'new_status' => $targetStatus,
                'destination_facility_id' => ! empty($payload['destination_facility_id'])
                    ? (int) $payload['destination_facility_id']
                    : null,
                'reference_code' => isset($payload['reference_code']) && trim((string) $payload['reference_code']) !== ''
                    ? strtoupper(trim((string) $payload['reference_code']))
                    : null,
                'recipient_name' => isset($payload['recipient_name']) && trim((string) $payload['recipient_name']) !== ''
                    ? trim((string) $payload['recipient_name'])
                    : null,
                'handover_temperature_c' => isset($payload['handover_temperature_c']) && $payload['handover_temperature_c'] !== ''
                    ? (float) $payload['handover_temperature_c']
                    : null,
                'reason_notes' => isset($payload['reason_notes']) && trim((string) $payload['reason_notes']) !== ''
                    ? trim((string) $payload['reason_notes'])
                    : null,
                'mutated_at' => now(),
            ]);
        });
    }

    /**
     * Validate state machine transitions and cold-chain safety rules before mutating a locked unit.
     */
    private function assertValidTransition(
        BloodUnit $unit,
        BloodUnitStatus $currentStatus,
        InventoryMutationType $mutationType
    ): void {
        if (in_array($currentStatus, [BloodUnitStatus::DISPENSED, BloodUnitStatus::DISCARDED], true)) {
            throw ValidationException::withMessages([
                'blood_unit_id' => "Kantong {$unit->bag_barcode} berstatus final ({$currentStatus->label()}) dan tidak dapat dimutasi ulang.",
            ]);
        }

        if (in_array($mutationType, [
            InventoryMutationType::PATIENT_TRANSFUSION,
            InventoryMutationType::INTER_UDD_TRANSFER,
        ], true)) {
            if (! in_array($currentStatus, [BloodUnitStatus::AVAILABLE, BloodUnitStatus::RESERVED], true)) {
                throw ValidationException::withMessages([
                    'blood_unit_id' => "Kantong {$unit->bag_barcode} harus berstatus Tersedia atau Direservasi sebelum dikeluarkan.",
                ]);
            }

            if ($unit->is_expired) {
                throw ValidationException::withMessages([
                    'mutation_type' => "Kantong {$unit->bag_barcode} telah melewati tanggal kedaluwarsa ({$unit->expires_at->translatedFormat('d M Y')}) dan dilarang dikeluarkan untuk transfusi atau transfer. Gunakan mutasi Afkir / Kedaluwarsa.",
                ]);
            }
        }

        if ($mutationType === InventoryMutationType::RESERVATION_HOLD) {
            if ($currentStatus !== BloodUnitStatus::AVAILABLE || $unit->is_expired) {
                throw ValidationException::withMessages([
                    'blood_unit_id' => "Hanya kantong berstatus Tersedia dan belum kedaluwarsa yang dapat direservasi.",
                ]);
            }
        }

        if ($mutationType === InventoryMutationType::RESERVATION_RELEASE) {
            if ($currentStatus !== BloodUnitStatus::RESERVED) {
                throw ValidationException::withMessages([
                    'mutation_type' => "Hanya kantong berstatus Direservasi yang dapat dilepaskan kembali ke stok tersedia.",
                ]);
            }

            if ($unit->is_expired) {
                throw ValidationException::withMessages([
                    'mutation_type' => "Kantong {$unit->bag_barcode} sudah kedaluwarsa sehingga tidak dapat dikembalikan ke stok tersedia; catat sebagai Afkir.",
                ]);
            }
        }
    }

    /**
     * Return real-time book-to-physical stock reconciliation counts for the given facility (or network).
     *
     * @return array<string, int>
     */
    public function buildSummary(?int $facilityId = null): array
    {
        $mutBase = InventoryMutation::query();
        $unitBase = BloodUnit::query();

        if ($facilityId !== null) {
            $mutBase->forFacility($facilityId);
            $unitBase->forFacility($facilityId);
        }

        return [
            'total_mutations' => (clone $mutBase)->count(),
            'patient_transfusion' => (clone $mutBase)->where('mutation_type', InventoryMutationType::PATIENT_TRANSFUSION->value)->count(),
            'inter_udd_transfer' => (clone $mutBase)->where('mutation_type', InventoryMutationType::INTER_UDD_TRANSFER->value)->count(),
            'expired_damaged' => (clone $mutBase)->where('mutation_type', InventoryMutationType::EXPIRED_DAMAGED->value)->count(),
            'units_available' => (clone $unitBase)->available()->count(),
            'units_reserved' => (clone $unitBase)->where('status', BloodUnitStatus::RESERVED->value)->count(),
            'units_dispensed' => (clone $unitBase)->where('status', BloodUnitStatus::DISPENSED->value)->count(),
            'units_discarded' => (clone $unitBase)->where('status', BloodUnitStatus::DISCARDED->value)->count(),
        ];
    }
}

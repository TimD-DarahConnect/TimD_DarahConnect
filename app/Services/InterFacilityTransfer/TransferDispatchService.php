<?php

namespace App\Services\InterFacilityTransfer;

use App\Enums\BloodComponent;
use App\Enums\BloodUnitStatus;
use App\Enums\InventoryMutationType;
use App\Enums\TransferRequestStatus;
use App\Models\BloodTransferItem;
use App\Models\BloodTransferRequest;
use App\Models\BloodUnit;
use App\Models\InventoryMutation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TransferDispatchService
{
    /**
     * Inspect live FEFO available stock at the target UDD for every requested SPD line item.
     *
     * @return array<int, array<string, mixed>>
     */
    public function assessStockAvailability(BloodTransferRequest $transfer): array
    {
        $transfer->loadMissing('items');
        $hasUnitsTable = Schema::hasTable('blood_units');
        $assessment = [];

        foreach ($transfer->items as $item) {
            $candidates = $hasUnitsTable
                ? BloodUnit::query()
                    ->forFacility($transfer->target_udd_facility_id)
                    ->available()
                    ->where('blood_type', $item->blood_type->value)
                    ->where('rhesus', $item->rhesus->value)
                    ->where('component_type', $item->component_type->value)
                    ->orderByFefo()
                    ->get(['id', 'bag_barcode', 'expires_at', 'storage_unit_code', 'storage_temperature_c'])
                : collect();

            $availableCount = $candidates->count();
            $assessment[$item->id] = [
                'item' => $item,
                'available_count' => $availableCount,
                'suggested_approved' => min((int) $item->quantity_requested, $availableCount),
                'is_sufficient' => $availableCount >= (int) $item->quantity_requested,
                'candidate_barcodes' => $candidates->take((int) $item->quantity_requested)->pluck('bag_barcode')->all(),
                'temp_min' => $item->component_type->storageTempMin(),
                'temp_max' => $item->component_type->storageTempMax(),
                'temp_label' => $item->component_type->storageTempLabel(),
            ];
        }

        return $assessment;
    }

    /**
     * Atomically validate FEFO stock, enforce cold-chain departure temperature compliance,
     * dispense allocated blood units, record coolbox seal & courier, and transition SPD to IN_TRANSIT.
     *
     * @param  array<string, mixed>  $payload
     */
    public function dispatchTransfer(
        BloodTransferRequest $transfer,
        User $uddStaff,
        array $payload
    ): BloodTransferRequest {
        if (! $transfer->canBeDispatchedByUdd()) {
            throw ValidationException::withMessages([
                'coolbox_seal_number' => "Dokumen {$transfer->spd_number} berstatus {$transfer->status->label()} dan tidak dapat diotorisasi ulang.",
            ]);
        }

        $transfer->loadMissing(['items', 'requestingFacility', 'targetUddFacility']);
        $ctx = $this->prepareDispatchContext($uddStaff, $payload);
        $this->validateQuantitiesAndTemperature($transfer, $ctx['approved_map'], $ctx['departure_temp']);

        return DB::transaction(fn (): BloodTransferRequest => $this->executeLockedDispatch($transfer->id, $ctx));
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function prepareDispatchContext(User $uddStaff, array $payload): array
    {
        $rawNotes = isset($payload['authorization_notes']) ? trim((string) $payload['authorization_notes']) : '';

        return [
            'staff_id' => $uddStaff->id,
            'approved_map' => is_array($payload['approved_quantities'] ?? null) ? $payload['approved_quantities'] : [],
            'departure_temp' => (float) $payload['departure_temperature_c'],
            'seal_number' => Str::upper(trim((string) $payload['coolbox_seal_number'])),
            'courier_name' => trim((string) $payload['courier_name']),
            'auth_notes' => $rawNotes !== '' ? $rawNotes : null,
            'has_units' => Schema::hasTable('blood_units'),
            'has_mutations' => Schema::hasTable('inventory_mutations') && class_exists(InventoryMutation::class),
        ];
    }

    /**
     * @param  array<int|string, mixed>  $approvedMap
     */
    private function validateQuantitiesAndTemperature(BloodTransferRequest $transfer, array $approvedMap, float $departureTemp): void
    {
        $totalApproved = 0;
        $tempErrors = [];
        $qtyErrors = [];

        foreach ($transfer->items as $item) {
            $qty = max(0, (int) ($approvedMap[$item->id] ?? 0));
            if ($qty > (int) $item->quantity_requested) {
                $qtyErrors["approved_quantities.{$item->id}"] = "Jumlah diotorisasi untuk {$item->blood_group_label} {$item->component_type->value} ({$qty}) tidak boleh melebihi permintaan ({$item->quantity_requested}).";
                continue;
            }
            if ($qty === 0) {
                continue;
            }

            $totalApproved += $qty;
            /** @var BloodComponent $component */
            $component = $item->component_type;
            if (! $component->isTemperatureWithinRange($departureTemp)) {
                $tempErrors['departure_temperature_c'] = sprintf(
                    'Suhu keberangkatan %.1f °C berada di luar rentang rantai dingin aman untuk %s (%s). Kalibrasi ulang coolbox sebelum pengiriman.',
                    $departureTemp,
                    $component->label(),
                    $component->storageTempLabel()
                );
            }
        }

        if ($qtyErrors !== []) {
            throw ValidationException::withMessages($qtyErrors);
        }
        if ($totalApproved === 0) {
            throw ValidationException::withMessages([
                'approved_quantities' => 'Minimal 1 kantong harus diotorisasi untuk mengirim coolbox. Jika stok kosong, gunakan tombol Tolak SPD.',
            ]);
        }
        if ($tempErrors !== []) {
            throw ValidationException::withMessages($tempErrors);
        }
    }

    /**
     * @param  array<string, mixed>  $ctx
     */
    private function executeLockedDispatch(int $transferId, array $ctx): BloodTransferRequest
    {
        /** @var BloodTransferRequest $lockedTransfer */
        $lockedTransfer = BloodTransferRequest::query()
            ->with(['items', 'requestingFacility'])
            ->whereKey($transferId)
            ->lockForUpdate()
            ->firstOrFail();

        if (! $lockedTransfer->canBeDispatchedByUdd()) {
            throw ValidationException::withMessages([
                'coolbox_seal_number' => "Dokumen {$lockedTransfer->spd_number} sudah diproses sebelumnya.",
            ]);
        }

        $ctx['now'] = now();
        foreach ($lockedTransfer->items as $item) {
            $qtyApproved = max(0, (int) ($ctx['approved_map'][$item->id] ?? 0));
            $barcodes = ($qtyApproved > 0 && $ctx['has_units'])
                ? $this->dispenseUnitsForItem($lockedTransfer, $item, $ctx)
                : [];

            $item->update([
                'quantity_approved' => $qtyApproved,
                'assigned_barcodes' => $barcodes,
            ]);
        }

        $lockedTransfer->update([
            'status' => TransferRequestStatus::IN_TRANSIT,
            'authorized_by' => $ctx['staff_id'],
            'authorized_at' => $ctx['now'],
            'authorization_notes' => $ctx['auth_notes'],
            'coolbox_seal_number' => $ctx['seal_number'],
            'courier_name' => $ctx['courier_name'],
            'departure_temperature_c' => $ctx['departure_temp'],
            'dispatched_at' => $ctx['now'],
        ]);

        return $lockedTransfer->fresh(['items', 'requestingFacility', 'targetUddFacility', 'authorizer']);
    }

    /**
     * @param  array<string, mixed>  $ctx
     * @return array<int, string>
     */
    private function dispenseUnitsForItem(BloodTransferRequest $lockedTransfer, BloodTransferItem $item, array $ctx): array
    {
        $qtyApproved = max(0, (int) ($ctx['approved_map'][$item->id] ?? 0));
        $matchedUnits = BloodUnit::query()
            ->forFacility($lockedTransfer->target_udd_facility_id)
            ->available()
            ->where('blood_type', $item->blood_type->value)
            ->where('rhesus', $item->rhesus->value)
            ->where('component_type', $item->component_type->value)
            ->orderByFefo()
            ->limit($qtyApproved)
            ->lockForUpdate()
            ->get();

        if ($matchedUnits->count() < $qtyApproved) {
            throw ValidationException::withMessages([
                "approved_quantities.{$item->id}" => "Stok fisik tersedia untuk {$item->blood_group_label} {$item->component_type->value} saat ini hanya {$matchedUnits->count()} kantong (kurang dari {$qtyApproved} yang diotorisasi).",
            ]);
        }

        $assignedBarcodes = [];
        foreach ($matchedUnits as $unit) {
            $prevStatus = $unit->status;
            $unit->status = BloodUnitStatus::DISPENSED;
            $unit->save();
            $assignedBarcodes[] = $unit->bag_barcode;

            if ($ctx['has_mutations']) {
                $this->recordDispenseMutation($unit, $lockedTransfer, $ctx + ['prev_status' => $prevStatus]);
            }
        }

        return $assignedBarcodes;
    }

    /**
     * @param  array<string, mixed>  $ctx
     */
    private function recordDispenseMutation(BloodUnit $unit, BloodTransferRequest $lockedTransfer, array $ctx): void
    {
        InventoryMutation::create([
            'blood_unit_id' => $unit->id,
            'facility_id' => $unit->facility_id,
            'performed_by' => $ctx['staff_id'],
            'mutation_type' => InventoryMutationType::INTER_UDD_TRANSFER,
            'previous_status' => $ctx['prev_status'],
            'new_status' => BloodUnitStatus::DISPENSED,
            'destination_facility_id' => $lockedTransfer->requesting_facility_id,
            'reference_code' => $lockedTransfer->spd_number,
            'recipient_name' => "{$ctx['courier_name']} ({$lockedTransfer->requestingFacility?->name})",
            'handover_temperature_c' => $ctx['departure_temp'],
            'reason_notes' => "Otorisasi transfer SPD {$lockedTransfer->spd_number} — Segel Coolbox {$ctx['seal_number']}.",
            'mutated_at' => $ctx['now'],
        ]);
    }

    /**
     * Officially reject a submitted SPD request when stock is critically unavailable.
     */
    public function rejectTransfer(
        BloodTransferRequest $transfer,
        User $uddStaff,
        string $reason
    ): BloodTransferRequest {
        if (! $transfer->canBeDispatchedByUdd()) {
            throw ValidationException::withMessages([
                'authorization_notes' => "Dokumen {$transfer->spd_number} sudah tidak dapat ditolak pada status {$transfer->status->label()}.",
            ]);
        }

        $transfer->update([
            'status' => TransferRequestStatus::REJECTED,
            'authorized_by' => $uddStaff->id,
            'authorized_at' => now(),
            'authorization_notes' => trim($reason),
        ]);

        return $transfer->fresh();
    }

    public function generateSuggestedSealNumber(): string
    {
        return 'SEAL-'.now()->format('ymd').'-'.Str::upper(Str::random(4));
    }
}

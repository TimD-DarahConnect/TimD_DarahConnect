<?php

namespace App\Services\InterFacilityTransfer;

use App\Enums\BloodComponent;
use App\Enums\TransferRequestStatus;
use App\Models\BloodTransferItem;
use App\Models\BloodTransferRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransferReceiptService
{
    /**
     * Evaluate whether arrival temperature or broken coolbox seal constitutes a cold-chain excursion.
     *
     * @return array{excursion: bool, reasons: array<int, string>, temp_delta: float|null}
     */
    public function evaluateColdChainExcursion(
        BloodTransferRequest $transfer,
        float $arrivalTemp,
        bool $sealIntact
    ): array {
        $transfer->loadMissing('items');
        $reasons = [];

        if (! $sealIntact) {
            $reasons[] = "Segel fisik coolbox ({$transfer->coolbox_seal_number}) dilaporkan tidak utuh / rusak saat tiba di BDRS.";
        }

        foreach ($transfer->items as $item) {
            if ((int) $item->quantity_approved <= 0) {
                continue;
            }

            /** @var BloodComponent $component */
            $component = $item->component_type;
            if (! $component->isTemperatureWithinRange($arrivalTemp)) {
                $reasons[] = sprintf(
                    'Suhu tiba %.1f °C di luar batas rantai dingin aman %s (%s).',
                    $arrivalTemp,
                    $component->label(),
                    $component->storageTempLabel()
                );
            }
        }

        $tempDelta = $transfer->departure_temperature_c !== null
            ? round($arrivalTemp - (float) $transfer->departure_temperature_c, 1)
            : null;

        return [
            'excursion' => $reasons !== [],
            'reasons' => array_values(array_unique($reasons)),
            'temp_delta' => $tempDelta,
        ];
    }

    /**
     * Atomically verify physical arrival at BDRS, record arrival temperature & seal integrity,
     * enforce exact bag accountability (received_ok + rejected_damaged == approved),
     * flag cold-chain excursions, and close the transfer as RECEIVED.
     *
     * @param  array<string, mixed>  $payload
     */
    public function confirmArrivalReceipt(
        BloodTransferRequest $transfer,
        User $bdrsStaff,
        array $payload
    ): BloodTransferRequest {
        if (! $transfer->canBeReceivedByBdrs()) {
            throw ValidationException::withMessages([
                'arrival_temperature_c' => "Dokumen {$transfer->spd_number} berstatus {$transfer->status->label()} dan tidak dapat diverifikasi penerimaannya.",
            ]);
        }

        $transfer->loadMissing('items');

        $arrivalTemp = (float) $payload['arrival_temperature_c'];
        $sealIntact = filter_var($payload['seal_intact'], FILTER_VALIDATE_BOOLEAN);
        $okMap = is_array($payload['received_ok'] ?? null) ? $payload['received_ok'] : [];
        $rejMap = is_array($payload['rejected_damaged'] ?? null) ? $payload['rejected_damaged'] : [];

        // Validate exact accountability for every approved item
        $errors = [];
        foreach ($transfer->items as $item) {
            $approved = (int) $item->quantity_approved;
            if ($approved <= 0) {
                continue;
            }

            $okQty = max(0, (int) ($okMap[$item->id] ?? 0));
            $rejQty = max(0, (int) ($rejMap[$item->id] ?? 0));

            if (($okQty + $rejQty) !== $approved) {
                $errors["received_ok.{$item->id}"] = "Total diterima layak ({$okQty}) + ditolak/rusak ({$rejQty}) untuk {$item->blood_group_label} {$item->component_type->value} harus tepat sama dengan jumlah dikirim ({$approved} kantong).";
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $evaluation = $this->evaluateColdChainExcursion($transfer, $arrivalTemp, $sealIntact);
        $rawNotes = isset($payload['receipt_notes']) ? trim((string) $payload['receipt_notes']) : '';
        $finalNotes = $rawNotes !== ''
            ? $rawNotes
            : ($evaluation['excursion']
                ? 'Peringatan deviasi rantai dingin terdeteksi: '.implode(' ', $evaluation['reasons'])
                : 'Kiriman coolbox tiba utuh, suhu rantai dingin sesuai standar, dan seluruh kantong telah diterima valid oleh BDRS.');

        return DB::transaction(function () use (
            $transfer,
            $bdrsStaff,
            $arrivalTemp,
            $sealIntact,
            $okMap,
            $rejMap,
            $evaluation,
            $finalNotes
        ): BloodTransferRequest {
            /** @var BloodTransferRequest $locked */
            $locked = BloodTransferRequest::query()
                ->with('items')
                ->whereKey($transfer->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->canBeReceivedByBdrs()) {
                throw ValidationException::withMessages([
                    'arrival_temperature_c' => "Dokumen {$locked->spd_number} sudah dikonfirmasi penerimaannya sebelumnya.",
                ]);
            }

            /** @var BloodTransferItem $item */
            foreach ($locked->items as $item) {
                $approved = (int) $item->quantity_approved;
                if ($approved <= 0) {
                    $item->update([
                        'quantity_received_ok' => 0,
                        'quantity_rejected_damaged' => 0,
                    ]);
                    continue;
                }

                $item->update([
                    'quantity_received_ok' => max(0, (int) ($okMap[$item->id] ?? 0)),
                    'quantity_rejected_damaged' => max(0, (int) ($rejMap[$item->id] ?? 0)),
                ]);
            }

            $locked->update([
                'status' => TransferRequestStatus::RECEIVED,
                'received_by' => $bdrsStaff->id,
                'received_at' => now(),
                'arrival_temperature_c' => $arrivalTemp,
                'seal_intact' => $sealIntact,
                'cold_chain_excursion' => $evaluation['excursion'],
                'receipt_notes' => $finalNotes,
            ]);

            return $locked->fresh(['items', 'requestingFacility', 'targetUddFacility', 'receiver', 'authorizer']);
        });
    }
}

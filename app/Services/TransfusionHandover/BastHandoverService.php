<?php

namespace App\Services\TransfusionHandover;

use App\Enums\BastHandoverStatus;
use App\Enums\BloodUnitStatus;
use App\Enums\InventoryMutationType;
use App\Models\BastHandover;
use App\Models\BloodUnit;
use App\Models\CrossmatchTest;
use App\Models\InventoryMutation;
use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class BastHandoverService
{
    /**
     * Issue an official digital BAST handover record from a compatible crossmatch test,
     * atomically dispensing the matched blood unit and recording a stock outflow ledger entry when available.
     *
     * @param  array<string, mixed>  $payload
     */
    public function issueBast(CrossmatchTest $crossmatch, User $staff, array $payload): BastHandover
    {
        if (! $crossmatch->isCompatible()) {
            throw ValidationException::withMessages([
                'crossmatch_test_id' => 'Hanya kantong darah dengan hasil uji silang serasi KOMPATIBEL yang diizinkan diterbitkan BAST.',
            ]);
        }

        if ($crossmatch->hasBastHandover()) {
            throw ValidationException::withMessages([
                'crossmatch_test_id' => "Uji crossmatch {$crossmatch->crossmatch_code} sudah memiliki dokumen BAST resmi.",
            ]);
        }

        $crossmatch->loadMissing(['bloodRequest', 'bloodUnit', 'facility']);

        return DB::transaction(function () use ($crossmatch, $staff, $payload): BastHandover {
            /** @var BloodUnit $unit */
            $unit = BloodUnit::query()
                ->whereKey($crossmatch->blood_unit_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($unit->status, [BloodUnitStatus::DISPENSED, BloodUnitStatus::DISCARDED], true)) {
                throw ValidationException::withMessages([
                    'crossmatch_test_id' => "Kantong {$unit->bag_barcode} berstatus {$unit->status->label()} dan tidak dapat diserahterimakan ulang.",
                ]);
            }

            if ($unit->is_expired) {
                throw ValidationException::withMessages([
                    'crossmatch_test_id' => "Kantong {$unit->bag_barcode} telah melewati tanggal kedaluwarsa dan tidak boleh diserahkan kepada pasien.",
                ]);
            }

            $signImmediately = filter_var($payload['sign_immediately'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $now = now();

            $bast = BastHandover::create([
                'crossmatch_test_id' => $crossmatch->id,
                'blood_request_id' => $crossmatch->blood_request_id,
                'blood_unit_id' => $unit->id,
                'facility_id' => $crossmatch->facility_id,
                'handed_over_by' => $staff->id,
                'confirmed_by_user_id' => $signImmediately ? $staff->id : null,
                'recipient_name' => trim((string) $payload['recipient_name']),
                'recipient_relationship' => trim((string) $payload['recipient_relationship']),
                'recipient_id_number' => isset($payload['recipient_id_number']) && trim((string) $payload['recipient_id_number']) !== ''
                    ? trim((string) $payload['recipient_id_number'])
                    : null,
                'recipient_phone' => isset($payload['recipient_phone']) && trim((string) $payload['recipient_phone']) !== ''
                    ? trim((string) $payload['recipient_phone'])
                    : null,
                'handover_temperature_c' => (float) $payload['handover_temperature_c'],
                'bag_visual_ok' => (bool) ($payload['bag_visual_ok'] ?? true),
                'handover_notes' => isset($payload['handover_notes']) && trim((string) $payload['handover_notes']) !== ''
                    ? trim((string) $payload['handover_notes'])
                    : null,
                'status' => $signImmediately
                    ? BastHandoverStatus::SIGNED_COMPLETED
                    : BastHandoverStatus::ISSUED_AWAITING_SIGNATURE,
                'staff_signed_at' => $now,
                'recipient_signed_at' => $signImmediately ? $now : null,
            ]);

            $previousStatus = $unit->status;
            $unit->status = BloodUnitStatus::DISPENSED;
            $unit->save();

            // Synchronize immutable outflow ledger when BloodInventory mutations table is available
            if (Schema::hasTable('inventory_mutations') && class_exists(InventoryMutation::class)) {
                InventoryMutation::create([
                    'blood_unit_id' => $unit->id,
                    'facility_id' => $unit->facility_id,
                    'performed_by' => $staff->id,
                    'mutation_type' => InventoryMutationType::PATIENT_TRANSFUSION,
                    'previous_status' => $previousStatus,
                    'new_status' => BloodUnitStatus::DISPENSED,
                    'destination_facility_id' => $crossmatch->bloodRequest?->facility_id,
                    'reference_code' => $bast->bast_number,
                    'recipient_name' => $bast->recipient_name,
                    'handover_temperature_c' => $bast->handover_temperature_c,
                    'reason_notes' => "Serah terima transfusi pasien berdasarkan BAST {$bast->bast_number} (Crossmatch {$crossmatch->crossmatch_code}).",
                    'mutated_at' => $now,
                ]);
            }

            if ($crossmatch->bloodRequest) {
                app(RequestFulfillmentSyncService::class)->syncRequestFulfillment($crossmatch->bloodRequest);
            }

            return $bast;
        });
    }

    /**
     * Digitally countersign a BAST document by the patient's family requester or counter staff.
     */
    public function confirmRecipientSignature(BastHandover $bast, User $signer, ?string $notes = null): BastHandover
    {
        if ($bast->isSignedCompleted()) {
            return $bast;
        }

        $updates = [
            'status' => BastHandoverStatus::SIGNED_COMPLETED,
            'confirmed_by_user_id' => $signer->id,
            'recipient_signed_at' => now(),
        ];

        if ($notes !== null && trim($notes) !== '') {
            $existing = trim((string) $bast->handover_notes);
            $updates['handover_notes'] = $existing !== ''
                ? $existing."\n[Konfirmasi Penerima]: ".trim($notes)
                : '[Konfirmasi Penerima]: '.trim($notes);
        }

        $bast->update($updates);
        $bast->loadMissing('bloodRequest');

        if ($bast->bloodRequest) {
            app(RequestFulfillmentSyncService::class)->syncRequestFulfillment($bast->bloodRequest);
        }

        return $bast->fresh();
    }

    /**
     * Render a crisp vector SVG QR Code encoding the BAST document authenticity signature.
     */
    public function generateVerificationQrSvg(BastHandover $bast, int $size = 148): string
    {
        $bast->loadMissing(['bloodUnit', 'bloodRequest']);
        $payload = implode('|', [
            'DC-BAST-VERIFY',
            $bast->bast_number,
            $bast->bloodUnit?->bag_barcode ?? '-',
            $bast->bloodRequest?->request_code ?? '-',
            $bast->short_verification_code,
        ]);

        if (class_exists(QrCode::class)) {
            $rendered = QrCode::format('svg')
                ->size($size)
                ->margin(1)
                ->errorCorrection('M')
                ->color(15, 23, 42)
                ->backgroundColor(255, 255, 255)
                ->generate($payload);

            return trim((string) $rendered);
        }

        if (class_exists(Writer::class)) {
            $renderer = new ImageRenderer(
                new RendererStyle($size, 1),
                new SvgImageBackEnd
            );

            return trim((new Writer($renderer))->writeString($payload));
        }

        return '';
    }

    /**
     * Return a base64 SVG data URI suitable for embedding inside DomPDF templates.
     */
    public function generateVerificationQrDataUri(BastHandover $bast, int $size = 132): string
    {
        $svg = $this->generateVerificationQrSvg($bast, $size);

        return $svg !== '' ? 'data:image/svg+xml;base64,'.base64_encode($svg) : '';
    }
}

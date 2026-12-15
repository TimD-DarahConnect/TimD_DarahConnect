<?php

namespace App\Services\ClinicalDonation;

use App\Enums\BloodDonationStatus;
use App\Enums\BloodType;
use App\Enums\DonorBookingStatus;
use App\Enums\DonorCommitmentStatus;
use App\Enums\Rhesus;
use App\Models\BloodDonation;
use App\Models\PhysicalExamination;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PhlebotomyService
{
    /**
     * Record a verified phlebotomy collection for an eligible physical examination,
     * synchronize donor cooldown timestamp, and close linked booking/commitment records.
     *
     * @param  array<string, mixed>  $payload
     */
    public function recordPhlebotomy(
        PhysicalExamination $examination,
        User $phlebotomist,
        array $payload
    ): BloodDonation {
        if (! $examination->isEligible()) {
            throw ValidationException::withMessages([
                'physical_examination_id' => 'Pendonor dengan status penundaan klinis tidak dapat diproses ke ruang flebotomi.',
            ]);
        }

        if ($examination->hasPhlebotomyRecord()) {
            throw ValidationException::withMessages([
                'physical_examination_id' => 'Pemeriksaan fisik ini sudah memiliki catatan pengambilan darah (flebotomi).',
            ]);
        }

        $examination->loadMissing(['donor', 'booking', 'commitment']);
        $donor = $examination->donor;

        if (! $donor) {
            throw ValidationException::withMessages([
                'physical_examination_id' => 'Data identitas pendonor pada pemeriksaan fisik tidak ditemukan.',
            ]);
        }

        $rawBarcode = trim((string) ($payload['bag_barcode'] ?? ''));
        $normalizedBarcode = $rawBarcode !== ''
            ? Str::upper($rawBarcode)
            : BloodDonation::generateUniqueBagBarcode();

        if (BloodDonation::where('bag_barcode', $normalizedBarcode)->exists()) {
            throw ValidationException::withMessages([
                'bag_barcode' => "Nomor barcode kantong {$normalizedBarcode} sudah terdaftar di sistem. Gunakan label barcode fisik yang unik.",
            ]);
        }

        $bloodType = $donor->blood_type?->value
            ?? (string) ($payload['blood_type'] ?? BloodType::O->value);
        $rhesus = $donor->rhesus?->value
            ?? (string) ($payload['rhesus'] ?? Rhesus::POSITIVE->value);

        $collectedAt = ! empty($payload['collected_at'])
            ? Carbon::parse((string) $payload['collected_at'])
            : now();

        return DB::transaction(function () use (
            $examination,
            $donor,
            $phlebotomist,
            $normalizedBarcode,
            $bloodType,
            $rhesus,
            $payload,
            $collectedAt
        ): BloodDonation {
            $donation = BloodDonation::create([
                'bag_barcode' => $normalizedBarcode,
                'physical_examination_id' => $examination->id,
                'facility_id' => $examination->facility_id,
                'donor_id' => $donor->id,
                'phlebotomist_id' => $phlebotomist->id,
                'blood_type' => $bloodType,
                'rhesus' => $rhesus,
                'component_type' => (string) $payload['component_type'],
                'bag_type' => (string) $payload['bag_type'],
                'volume_ml' => (int) $payload['volume_ml'],
                'venipuncture_arm' => (string) $payload['venipuncture_arm'],
                'duration_minutes' => (int) $payload['duration_minutes'],
                'donor_reaction' => (string) $payload['donor_reaction'],
                'reaction_notes' => isset($payload['reaction_notes']) && trim((string) $payload['reaction_notes']) !== ''
                    ? trim((string) $payload['reaction_notes'])
                    : null,
                'status' => BloodDonationStatus::AWAITING_IMLTD,
                'collected_at' => $collectedAt,
            ]);

            // Update donor cooldown baseline (users.last_donated_at) & fill blood group if missing
            $donorUpdates = [];
            if ($donor->last_donated_at === null || $donor->last_donated_at->lt($collectedAt->copy()->startOfDay())) {
                $donorUpdates['last_donated_at'] = $collectedAt->toDateString();
            }
            if ($donor->blood_type === null) {
                $donorUpdates['blood_type'] = $bloodType;
            }
            if ($donor->rhesus === null) {
                $donorUpdates['rhesus'] = $rhesus;
            }
            if ($donorUpdates !== []) {
                $donor->update($donorUpdates);
            }

            // Close linked DonorBooking -> completed
            if ($examination->booking && in_array($examination->booking->status, [
                DonorBookingStatus::CONFIRMED,
                DonorBookingStatus::CHECKED_IN,
            ], true)) {
                $examination->booking->update([
                    'status' => DonorBookingStatus::COMPLETED,
                    'checked_in_at' => $examination->booking->checked_in_at ?? $examination->examined_at ?? $collectedAt,
                ]);
            }

            // Close linked DonorCommitment -> completed
            if ($examination->commitment && in_array($examination->commitment->status, [
                DonorCommitmentStatus::COMMITTED,
                DonorCommitmentStatus::ARRIVED,
            ], true)) {
                $examination->commitment->update([
                    'status' => DonorCommitmentStatus::COMPLETED,
                    'arrived_at' => $examination->commitment->arrived_at ?? $examination->examined_at ?? $collectedAt,
                    'completed_at' => $collectedAt,
                ]);
            }

            return $donation;
        });
    }

    /**
     * Render a deterministic, clean 1D barcode visual SVG for blood bag label printing.
     */
    public function renderBagBarcodeSvg(string $code): string
    {
        $clean = preg_replace('/[^A-Z0-9\-_]/', '', Str::upper($code)) ?: 'DC-FLB';
        $bars = [];
        $x = 8;

        // Quiet zone + start guard bars
        $bars[] = [$x, 2];
        $x += 4;
        $bars[] = [$x, 1];
        $x += 3;
        $bars[] = [$x, 2];
        $x += 5;

        $chars = str_split($clean);
        foreach ($chars as $char) {
            $ord = ord($char);
            $pattern = [
                (($ord >> 0) & 1) ? 3 : 1,
                (($ord >> 1) & 1) ? 2 : 1,
                (($ord >> 2) & 1) ? 3 : 1,
                (($ord >> 3) & 1) ? 2 : 1,
                (($ord >> 4) & 1) ? 3 : 1,
                (($ord >> 5) & 1) ? 2 : 1,
            ];

            foreach ($pattern as $idx => $width) {
                if ($idx % 2 === 0) {
                    $bars[] = [$x, $width];
                }
                $x += $width + 1;
            }
            $x += 1;
        }

        // Stop guard bars
        $bars[] = [$x, 2];
        $x += 4;
        $bars[] = [$x, 1];
        $x += 3;
        $bars[] = [$x, 2];
        $totalWidth = $x + 10;

        $rects = '';
        foreach ($bars as [$barX, $barW]) {
            $rects .= sprintf(
                '<rect x="%d" y="6" width="%d" height="48" fill="#0f172a" />',
                $barX,
                $barW
            );
        }

        $escaped = htmlspecialchars($clean, ENT_QUOTES, 'UTF-8');

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d 72" width="100%%" height="72" role="img" aria-label="Barcode Kantong %s">%s<text x="%d" y="68" text-anchor="middle" font-family="ui-monospace, SFMono-Regular, Menlo, Consolas, monospace" font-size="11" font-weight="700" letter-spacing="2" fill="#0f172a">%s</text></svg>',
            $totalWidth,
            $escaped,
            $rects,
            (int) floor($totalWidth / 2),
            $escaped
        );
    }
}

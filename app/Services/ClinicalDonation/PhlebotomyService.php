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
        $donor = $this->assertEligibleForPhlebotomy($examination);
        $normalized = $this->normalizePhlebotomyPayload($donor, $payload);

        return DB::transaction(function () use ($examination, $donor, $phlebotomist, $normalized): BloodDonation {
            $donation = $this->persistDonation($examination, $phlebotomist, $normalized);
            $this->syncDonorProfile($donor, $normalized);
            $this->closeLinkedBookingAndCommitment($examination, $normalized['collected_at']);

            return $donation;
        });
    }

    private function assertEligibleForPhlebotomy(PhysicalExamination $examination): User
    {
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
        if (! $examination->donor) {
            throw ValidationException::withMessages([
                'physical_examination_id' => 'Data identitas pendonor pada pemeriksaan fisik tidak ditemukan.',
            ]);
        }

        return $examination->donor;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function normalizePhlebotomyPayload(User $donor, array $payload): array
    {
        $rawBarcode = trim((string) ($payload['bag_barcode'] ?? ''));
        $barcode = $rawBarcode !== '' ? Str::upper($rawBarcode) : BloodDonation::generateUniqueBagBarcode();

        if (BloodDonation::where('bag_barcode', $barcode)->exists()) {
            throw ValidationException::withMessages([
                'bag_barcode' => "Nomor barcode kantong {$barcode} sudah terdaftar di sistem. Gunakan label barcode fisik yang unik.",
            ]);
        }

        $notes = isset($payload['reaction_notes']) ? trim((string) $payload['reaction_notes']) : '';

        return [
            'donor_id' => $donor->id,
            'bag_barcode' => $barcode,
            'blood_type' => $donor->blood_type?->value ?? (string) ($payload['blood_type'] ?? BloodType::O->value),
            'rhesus' => $donor->rhesus?->value ?? (string) ($payload['rhesus'] ?? Rhesus::POSITIVE->value),
            'component_type' => (string) $payload['component_type'],
            'bag_type' => (string) $payload['bag_type'],
            'volume_ml' => (int) $payload['volume_ml'],
            'venipuncture_arm' => (string) $payload['venipuncture_arm'],
            'duration_minutes' => (int) $payload['duration_minutes'],
            'donor_reaction' => (string) $payload['donor_reaction'],
            'reaction_notes' => $notes !== '' ? $notes : null,
            'collected_at' => ! empty($payload['collected_at']) ? Carbon::parse((string) $payload['collected_at']) : now(),
        ];
    }

    /**
     * @param  array<string, mixed>  $normalized
     */
    private function persistDonation(PhysicalExamination $examination, User $phlebotomist, array $normalized): BloodDonation
    {
        return BloodDonation::create([
            'bag_barcode' => $normalized['bag_barcode'],
            'physical_examination_id' => $examination->id,
            'facility_id' => $examination->facility_id,
            'donor_id' => $normalized['donor_id'],
            'phlebotomist_id' => $phlebotomist->id,
            'blood_type' => $normalized['blood_type'],
            'rhesus' => $normalized['rhesus'],
            'component_type' => $normalized['component_type'],
            'bag_type' => $normalized['bag_type'],
            'volume_ml' => $normalized['volume_ml'],
            'venipuncture_arm' => $normalized['venipuncture_arm'],
            'duration_minutes' => $normalized['duration_minutes'],
            'donor_reaction' => $normalized['donor_reaction'],
            'reaction_notes' => $normalized['reaction_notes'],
            'status' => BloodDonationStatus::AWAITING_IMLTD,
            'collected_at' => $normalized['collected_at'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $normalized
     */
    private function syncDonorProfile(User $donor, array $normalized): void
    {
        /** @var Carbon $collectedAt */
        $collectedAt = $normalized['collected_at'];
        $updates = [];

        if ($donor->last_donated_at === null || $donor->last_donated_at->lt($collectedAt->copy()->startOfDay())) {
            $updates['last_donated_at'] = $collectedAt->toDateString();
        }
        if ($donor->blood_type === null) {
            $updates['blood_type'] = $normalized['blood_type'];
        }
        if ($donor->rhesus === null) {
            $updates['rhesus'] = $normalized['rhesus'];
        }

        if ($updates !== []) {
            $donor->update($updates);
        }
    }

    private function closeLinkedBookingAndCommitment(PhysicalExamination $examination, Carbon $collectedAt): void
    {
        $booking = $examination->booking;
        if ($booking && in_array($booking->status, [DonorBookingStatus::CONFIRMED, DonorBookingStatus::CHECKED_IN], true)) {
            $booking->update([
                'status' => DonorBookingStatus::COMPLETED,
                'checked_in_at' => $booking->checked_in_at ?? $examination->examined_at ?? $collectedAt,
            ]);
        }

        $commitment = $examination->commitment;
        if ($commitment && in_array($commitment->status, [DonorCommitmentStatus::COMMITTED, DonorCommitmentStatus::ARRIVED], true)) {
            $commitment->update([
                'status' => DonorCommitmentStatus::COMPLETED,
                'arrived_at' => $commitment->arrived_at ?? $examination->examined_at ?? $collectedAt,
                'completed_at' => $collectedAt,
            ]);
        }
    }

    /**
     * Render a deterministic, clean 1D barcode visual SVG for blood bag label printing.
     */
    public function renderBagBarcodeSvg(string $code): string
    {
        $clean = preg_replace('/[^A-Z0-9\-_]/', '', Str::upper($code)) ?: 'DC-FLB';
        [$bars, $totalWidth] = $this->encodeBarcodeBars($clean);

        $rects = '';
        foreach ($bars as [$barX, $barW]) {
            $rects .= sprintf('<rect x="%d" y="6" width="%d" height="48" fill="#0f172a" />', $barX, $barW);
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

    /**
     * @return array{0: array<int, array{0: int, 1: int}>, 1: int}
     */
    private function encodeBarcodeBars(string $clean): array
    {
        $bars = [[8, 2], [12, 1], [15, 2]];
        $x = 20;

        foreach (str_split($clean) as $char) {
            $ord = ord($char);
            for ($bit = 0; $bit < 6; $bit++) {
                $isBar = ($bit % 2 === 0);
                $width = (($ord >> $bit) & 1) ? ($isBar ? 3 : 2) : 1;
                if ($isBar) {
                    $bars[] = [$x, $width];
                }
                $x += $width + 1;
            }
            $x += 1;
        }

        $bars[] = [$x, 2];
        $bars[] = [$x + 4, 1];
        $bars[] = [$x + 7, 2];

        return [$bars, $x + 17];
    }
}

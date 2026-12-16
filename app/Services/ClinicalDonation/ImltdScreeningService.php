<?php

namespace App\Services\ClinicalDonation;

use App\Enums\BloodDonationStatus;
use App\Enums\ImltdOutcome;
use App\Models\BloodDonation;
use App\Models\ImltdScreening;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ImltdScreeningService
{
    /**
     * Enforce strict zero-tolerance transfusion safety rules across the 4 mandatory IMLTD markers
     * (HIV, Hepatitis B / HBsAg, Hepatitis C / Anti-HCV, Syphilis).
     *
     * @param  array<string, mixed>  $payload
     * @return array{outcome: ImltdOutcome, reactive_parameters: array<int, string>, donation_status: BloodDonationStatus}
     */
    public function evaluateZeroTolerance(array $payload): array
    {
        $markers = [
            'hiv_result' => 'HIV (Anti-HIV 1/2)',
            'hbsag_result' => 'Hepatitis B (HBsAg)',
            'hcv_result' => 'Hepatitis C (Anti-HCV)',
            'syphilis_result' => 'Sifilis (TPHA/RPR)',
        ];

        $flagged = [];
        foreach ($markers as $field => $label) {
            $result = (string) ($payload[$field] ?? '');
            if ($result !== ImltdScreening::RESULT_NON_REACTIVE) {
                $tag = $result === ImltdScreening::RESULT_REACTIVE ? 'Reaktif' : 'Grayzone';
                $flagged[] = "{$label}: {$tag}";
            }
        }

        if ($flagged === []) {
            return [
                'outcome' => ImltdOutcome::CLEARED,
                'reactive_parameters' => [],
                'donation_status' => BloodDonationStatus::IMLTD_CLEARED,
            ];
        }

        return [
            'outcome' => ImltdOutcome::QUARANTINED_DISPOSED,
            'reactive_parameters' => $flagged,
            'donation_status' => BloodDonationStatus::QUARANTINED_DISPOSED,
        ];
    }

    /**
     * Atomically record an IMLTD laboratory screening verdict and lock/release the blood donation bag.
     *
     * @param  array<string, mixed>  $payload
     */
    public function recordScreening(
        BloodDonation $donation,
        User $analyst,
        array $payload
    ): ImltdScreening {
        return DB::transaction(function () use ($donation, $analyst, $payload): ImltdScreening {
            /** @var BloodDonation $lockedDonation */
            $lockedDonation = BloodDonation::query()
                ->whereKey($donation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedDonation->hasImltdScreening()) {
                throw ValidationException::withMessages([
                    'blood_donation_id' => "Kantong {$lockedDonation->bag_barcode} sudah memiliki hasil uji saring Lab IMLTD final.",
                ]);
            }

            if ($lockedDonation->status !== BloodDonationStatus::AWAITING_IMLTD) {
                throw ValidationException::withMessages([
                    'blood_donation_id' => "Kantong {$lockedDonation->bag_barcode} berstatus {$lockedDonation->status->label()} dan tidak lagi berada di antrean Lab IMLTD.",
                ]);
            }

            $verdict = $this->evaluateZeroTolerance($payload);

            $disposalCode = null;
            if ($verdict['outcome'] === ImltdOutcome::QUARANTINED_DISPOSED) {
                $rawDisposal = trim((string) ($payload['disposal_protocol_code'] ?? ''));
                $disposalCode = $rawDisposal !== ''
                    ? Str::upper($rawDisposal)
                    : ImltdScreening::generateDisposalCode();
            }

            $screening = ImltdScreening::create([
                'blood_donation_id' => $lockedDonation->id,
                'facility_id' => $lockedDonation->facility_id,
                'analyst_id' => $analyst->id,
                'test_method' => (string) $payload['test_method'],
                'hiv_result' => (string) $payload['hiv_result'],
                'hbsag_result' => (string) $payload['hbsag_result'],
                'hcv_result' => (string) $payload['hcv_result'],
                'syphilis_result' => (string) $payload['syphilis_result'],
                'outcome' => $verdict['outcome'],
                'reactive_parameters' => $verdict['reactive_parameters'],
                'disposal_protocol_code' => $disposalCode,
                'lab_notes' => isset($payload['lab_notes']) && trim((string) $payload['lab_notes']) !== ''
                    ? trim((string) $payload['lab_notes'])
                    : null,
                'screened_at' => now(),
            ]);

            $lockedDonation->update([
                'status' => $verdict['donation_status'],
            ]);

            return $screening;
        });
    }
}

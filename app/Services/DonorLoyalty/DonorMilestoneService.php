<?php

namespace App\Services\DonorLoyalty;

use App\Enums\DonorBookingStatus;
use App\Models\DonorBooking;
use App\Models\DonorMilestone;
use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class DonorMilestoneService
{
    /**
     * Count official verified blood donations recorded for a donor.
     */
    public function countVerifiedDonations(User $donor): int
    {
        if (Schema::hasTable('blood_donations')) {
            return (int) DB::table('blood_donations')
                ->where('donor_id', $donor->id)
                ->count();
        }

        return DonorBooking::forDonor($donor->id)
            ->where('status', DonorBookingStatus::COMPLETED->value)
            ->count();
    }

    /**
     * Automatically evaluate a donor's verified donation count, persist any newly earned milestones,
     * and return badge cards plus next-tier progress data.
     *
     * @return array<string, mixed>
     */
    public function syncAndEvaluateMilestones(User $donor): array
    {
        $verifiedCount = $this->countVerifiedDonations($donor);
        $definitions = DonorMilestone::tierDefinitions();

        $existingByTier = DonorMilestone::where('donor_id', $donor->id)
            ->get()
            ->keyBy('milestone_tier');

        foreach ($definitions as $tier => $meta) {
            if ($verifiedCount >= $tier && ! $existingByTier->has($tier)) {
                $certNo = DonorMilestone::generateCertificateNumber($donor->id, $tier);
                $created = DonorMilestone::create([
                    'donor_id' => $donor->id,
                    'milestone_tier' => $tier,
                    'badge_code' => $meta['code'],
                    'badge_title' => $meta['title'],
                    'certificate_number' => $certNo,
                    'verification_hash' => DonorMilestone::generateVerificationHash($certNo, $donor->id),
                    'donations_at_award' => $verifiedCount,
                    'awarded_at' => now(),
                ]);
                $existingByTier->put($tier, $created);
            }
        }

        $tierCards = [];
        $nextMilestone = null;

        foreach ($definitions as $tier => $meta) {
            /** @var DonorMilestone|null $earned */
            $earned = $existingByTier->get($tier);
            $isEarned = $earned !== null;

            if (! $isEarned && $nextMilestone === null) {
                $nextMilestone = [
                    'tier' => $tier,
                    'title' => $meta['title'],
                    'remaining' => max(0, $tier - $verifiedCount),
                    'progress_pct' => $tier > 0 ? min(100, round(($verifiedCount / $tier) * 100, 1)) : 0.0,
                ];
            }

            $tierCards[] = [
                'meta' => $meta,
                'earned' => $isEarned,
                'milestone' => $earned,
                'remaining' => max(0, $tier - $verifiedCount),
                'progress_pct' => $tier > 0 ? min(100, round(($verifiedCount / $tier) * 100, 1)) : 0.0,
            ];
        }

        return [
            'verified_donations' => $verifiedCount,
            'earned_count' => $existingByTier->count(),
            'total_tiers' => count($definitions),
            'tier_cards' => $tierCards,
            'next_milestone' => $nextMilestone,
            'estimated_lives_saved' => $verifiedCount * 3,
        ];
    }

    /**
     * Render a crisp vector SVG QR code encoding the E-Certificate authenticity signature.
     */
    public function generateCertificateQrSvg(DonorMilestone $milestone, int $size = 132): string
    {
        $payload = implode('|', [
            'DC-CERT-VERIFY',
            $milestone->certificate_number,
            'DONOR-'.$milestone->donor_id,
            'TIER-'.$milestone->milestone_tier,
            $milestone->short_verification_code,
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
     * Return a base64 SVG data URI for seamless DomPDF embedding.
     */
    public function generateCertificateQrDataUri(DonorMilestone $milestone, int $size = 128): string
    {
        $svg = $this->generateCertificateQrSvg($milestone, $size);

        return $svg !== '' ? 'data:image/svg+xml;base64,'.base64_encode($svg) : '';
    }
}

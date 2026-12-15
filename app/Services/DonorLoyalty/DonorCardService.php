<?php

namespace App\Services\DonorLoyalty;

use App\Models\DonorCard;
use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class DonorCardService
{
    /**
     * Issue a new encrypted E-Donor Card for a donor or return their existing active card.
     */
    public function issueOrRetrieveForDonor(User $donor, ?string $preferredCardNumber = null): DonorCard
    {
        $existing = DonorCard::where('donor_id', $donor->id)->first();
        if ($existing !== null) {
            return $existing;
        }

        return DB::transaction(function () use ($donor, $preferredCardNumber): DonorCard {
            $cardNumber = $preferredCardNumber && ! DonorCard::where('card_number', $preferredCardNumber)->exists()
                ? $preferredCardNumber
                : DonorCard::generateUniqueCardNumber();

            $token = DonorCard::generateFreshToken();
            $encrypted = $this->encryptCardPayload($donor, $cardNumber, $token);

            return DonorCard::create([
                'donor_id' => $donor->id,
                'card_number' => $cardNumber,
                'card_token' => $token,
                'encrypted_payload' => $encrypted,
                'status' => DonorCard::STATUS_ACTIVE,
                'issued_at' => now(),
            ]);
        });
    }

    /**
     * Rotate the donor card's cryptographic QR token and re-encrypt the payload,
     * immediately invalidating previously captured screenshots.
     */
    public function rotateToken(DonorCard $card): DonorCard
    {
        $card->loadMissing('donor');

        return DB::transaction(function () use ($card): DonorCard {
            $freshToken = DonorCard::generateFreshToken();
            $freshEncrypted = $this->encryptCardPayload($card->donor, $card->card_number, $freshToken);

            $card->update([
                'card_token' => $freshToken,
                'encrypted_payload' => $freshEncrypted,
                'token_rotated_at' => now(),
            ]);

            return $card->fresh('donor');
        });
    }

    /**
     * Decrypt and verify an E-Donor Card encrypted QR payload against the live active card record.
     */
    public function verifyEncryptedPayload(string $rawInput): ?DonorCard
    {
        $trimmed = trim($rawInput);
        if ($trimmed === '') {
            return null;
        }

        // Support direct manual lookup by printed card_number (DC-CARD-...)
        if (str_starts_with(strtoupper($trimmed), 'DC-CARD-')) {
            $card = DonorCard::with('donor')
                ->where('card_number', strtoupper($trimmed))
                ->where('status', DonorCard::STATUS_ACTIVE)
                ->first();

            if ($card !== null) {
                $card->update(['last_scanned_at' => now()]);
            }

            return $card;
        }

        try {
            $decrypted = Crypt::decryptString($trimmed);
        } catch (DecryptException) {
            return null;
        }

        $payload = json_decode($decrypted, true);
        if (
            ! is_array($payload)
            || ($payload['type'] ?? null) !== 'E_DONOR_CARD'
            || empty($payload['card_number'])
            || empty($payload['token'])
            || empty($payload['donor_id'])
        ) {
            return null;
        }

        $card = DonorCard::with('donor')
            ->where('card_number', $payload['card_number'])
            ->where('donor_id', (int) $payload['donor_id'])
            ->where('status', DonorCard::STATUS_ACTIVE)
            ->first();

        if ($card === null || ! hash_equals((string) $card->card_token, (string) $payload['token'])) {
            return null;
        }

        $card->update(['last_scanned_at' => now()]);

        return $card->fresh('donor');
    }

    /**
     * Render a crisp vector SVG QR Code encoding the AES-256 encrypted E-Donor Card payload.
     */
    public function generateQrSvg(DonorCard $card, int $size = 216): string
    {
        $payload = (string) $card->encrypted_payload;

        if (class_exists(QrCode::class)) {
            $rendered = QrCode::format('svg')
                ->size($size)
                ->margin(1)
                ->errorCorrection('L')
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

    private function encryptCardPayload(User $donor, string $cardNumber, string $token): string
    {
        $json = (string) json_encode([
            'v' => 1,
            'type' => 'E_DONOR_CARD',
            'card_number' => $cardNumber,
            'donor_id' => (int) $donor->id,
            'blood_group' => $donor->blood_group_label,
            'token' => $token,
            'iat' => now()->timestamp,
        ], JSON_UNESCAPED_SLASHES);

        return Crypt::encryptString($json);
    }
}

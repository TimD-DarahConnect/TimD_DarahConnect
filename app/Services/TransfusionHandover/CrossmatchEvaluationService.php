<?php

namespace App\Services\TransfusionHandover;

use App\Enums\CrossmatchResult;
use App\Models\BloodRequest;
use App\Models\BloodUnit;
use App\Services\DonorDiscovery\TransfusionCompatibilityService;

class CrossmatchEvaluationService
{
    public function __construct(
        private readonly TransfusionCompatibilityService $compatibilityService
    ) {}

    /**
     * Evaluate biological ABO/Rh + Component match alongside serological crossmatch phases.
     *
     * @param  array<string, string>  $phases
     * @return array{
     *     result: CrossmatchResult,
     *     abo_rh_compatible: bool,
     *     component_matched: bool,
     *     reasons: array<int, string>
     * }
     */
    public function evaluate(BloodRequest $bloodRequest, BloodUnit $bloodUnit, array $phases): array
    {
        $reasons = [];

        $componentMatched = $bloodUnit->component_type === $bloodRequest->component_type;
        if (! $componentMatched) {
            $reasons[] = "Jenis komponen kantong ({$bloodUnit->component_type->value}) tidak sesuai dengan komponen yang diminta pasien ({$bloodRequest->component_type->value}).";
        }

        $compatibleAbos = $this->compatibilityService->compatibleRecipientBloodTypes(
            $bloodUnit->blood_type,
            $bloodUnit->component_type
        );
        $compatibleRhesus = $this->compatibilityService->compatibleRecipientRhesus(
            $bloodUnit->rhesus,
            $bloodUnit->component_type
        );

        $aboRhCompatible = $componentMatched
            && in_array($bloodRequest->blood_type->value, $compatibleAbos, true)
            && in_array($bloodRequest->rhesus->value, $compatibleRhesus, true);

        if ($componentMatched && ! $aboRhCompatible) {
            $reasons[] = "Golongan darah kantong donor ({$bloodUnit->blood_group_label}) tidak kompatibel secara transfusi {$bloodUnit->component_type->value} untuk pasien bergolongan {$bloodRequest->blood_group_label}.";
        }

        $major = strtolower((string) ($phases['major_phase'] ?? 'negative'));
        $minor = strtolower((string) ($phases['minor_phase'] ?? 'negative'));
        $auto = strtolower((string) ($phases['auto_control'] ?? 'negative'));
        $dct = strtolower((string) ($phases['direct_coombs'] ?? 'negative'));

        if ($major !== 'negative') {
            $reasons[] = 'Fase Mayor menunjukkan reaksi aglutinasi/hemolisis ('.strtoupper($major).') — risiko reaksi transfusi hemolitik berat.';
        }

        if ($auto !== 'negative') {
            $reasons[] = 'Auto-Control positif — terdeteksi autoantibodi pada serum pasien yang memerlukan investigasi lanjutan.';
        }

        if ($minor !== 'negative') {
            $reasons[] = 'Fase Minor menunjukkan reaksi ('.strtoupper($minor).') — perlu evaluasi DPJP atau penggunaan komponen sel darah merah tercuci (washed PRC).';
        }

        if ($dct !== 'negative') {
            $reasons[] = 'Direct Antiglobulin Test (DCT) positif — perlu klarifikasi klinis sebelum darah dirilis.';
        }

        if (! $componentMatched || ! $aboRhCompatible || $major !== 'negative' || $auto !== 'negative') {
            return [
                'result' => CrossmatchResult::INCOMPATIBLE,
                'abo_rh_compatible' => $aboRhCompatible,
                'component_matched' => $componentMatched,
                'reasons' => $reasons,
            ];
        }

        if ($minor !== 'negative' || $dct !== 'negative') {
            return [
                'result' => CrossmatchResult::MINOR_INCOMPATIBLE,
                'abo_rh_compatible' => true,
                'component_matched' => true,
                'reasons' => $reasons,
            ];
        }

        return [
            'result' => CrossmatchResult::COMPATIBLE,
            'abo_rh_compatible' => true,
            'component_matched' => true,
            'reasons' => [],
        ];
    }
}

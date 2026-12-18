<?php

namespace App\Services\ClinicalDonation;

use App\Enums\PhysicalExaminationStatus;
use App\Models\User;
use Carbon\Carbon;

class PhysicalEligibilityService
{
    public const SYSTOLIC_MIN = 90;
    public const SYSTOLIC_MAX = 160;
    public const DIASTOLIC_MIN = 60;
    public const DIASTOLIC_MAX = 100;
    public const HB_MIN = 12.5;
    public const HB_MAX = 17.0;
    public const WEIGHT_MIN_350ML = 45.0;
    public const WEIGHT_MIN_450ML = 50.0;
    public const TEMP_MIN = 36.0;
    public const TEMP_MAX = 37.5;
    public const PULSE_MIN = 50;
    public const PULSE_MAX = 100;
    public const MIN_RECOVERY_DAYS = 60;

    /**
     * Evaluate donor physical examination vitals against Permenkes RI No. 91/2015 & UDD PMI criteria.
     *
     * @param  array<string, mixed>  $vitals
     * @return array{
     *     eligibility_status: PhysicalExaminationStatus,
     *     recommended_bag_volume_ml: int|null,
     *     deferral_reasons: array<int, string>,
     *     deferred_until: Carbon|null,
     *     vital_checks: array<int, array{key: string, label: string, value: string, range: string, passed: bool, note: string}>
     * }
     */
    public function evaluate(array $vitals, ?User $donor = null, ?string $manualDeferralType = null): array
    {
        $normalized = $this->normalizeVitals($vitals);
        $thresholdEval = $this->evaluateVitalThresholds($normalized);
        $intervalEval = $this->evaluateRecoveryInterval($donor);

        $reasons = array_merge($thresholdEval['reasons'], $intervalEval['reasons']);
        $vitalChecks = $this->buildVitalChecks($normalized, $thresholdEval['flags'], $intervalEval);

        return $this->resolveVerdict([
            'weight' => $normalized['weight'],
            'reasons' => $reasons,
            'suggested_days' => $thresholdEval['suggested_days'],
            'deferred_until' => $intervalEval['deferred_until'],
            'vital_checks' => $vitalChecks,
        ], $manualDeferralType);
    }

    /**
     * @param  array<string, mixed>  $vitals
     * @return array{systolic: int, diastolic: int, hb: float, weight: float, temp: float, pulse: int, arm_healthy: bool}
     */
    private function normalizeVitals(array $vitals): array
    {
        return [
            'systolic' => (int) ($vitals['systolic_bp'] ?? 0),
            'diastolic' => (int) ($vitals['diastolic_bp'] ?? 0),
            'hb' => round((float) ($vitals['hemoglobin_level'] ?? 0), 1),
            'weight' => round((float) ($vitals['weight_kg'] ?? 0), 1),
            'temp' => round((float) ($vitals['body_temperature_c'] ?? 36.6), 1),
            'pulse' => (int) ($vitals['pulse_bpm'] ?? 78),
            'arm_healthy' => (bool) ($vitals['arm_skin_healthy'] ?? true),
        ];
    }

    /**
     * @param  array{systolic: int, diastolic: int, hb: float, weight: float, temp: float, pulse: int, arm_healthy: bool}  $v
     * @return array{flags: array<string, bool>, reasons: array<int, string>, suggested_days: int}
     */
    private function evaluateVitalThresholds(array $v): array
    {
        $flags = [
            'bp' => $v['systolic'] >= self::SYSTOLIC_MIN && $v['systolic'] <= self::SYSTOLIC_MAX
                && $v['diastolic'] >= self::DIASTOLIC_MIN && $v['diastolic'] <= self::DIASTOLIC_MAX
                && $v['diastolic'] < $v['systolic'],
            'hb' => $v['hb'] >= self::HB_MIN && $v['hb'] <= self::HB_MAX,
            'weight' => $v['weight'] >= self::WEIGHT_MIN_350ML,
            'temp' => $v['temp'] >= self::TEMP_MIN && $v['temp'] <= self::TEMP_MAX,
            'pulse' => $v['pulse'] >= self::PULSE_MIN && $v['pulse'] <= self::PULSE_MAX,
            'arm' => $v['arm_healthy'],
        ];

        $hbContext = $v['hb'] < self::HB_MIN
            ? 'terlalu rendah (indikasi anemia ringan/sedang)'
            : 'melebihi ambang atas aman (indikasi polisitemia)';

        $rules = [
            ['bp', 7, "Tekanan darah {$v['systolic']}/{$v['diastolic']} mmHg berada di luar rentang aman PMI (".self::SYSTOLIC_MIN.'–'.self::SYSTOLIC_MAX.' / '.self::DIASTOLIC_MIN.'–'.self::DIASTOLIC_MAX.' mmHg).'],
            ['hb', 14, "Kadar Hemoglobin {$v['hb']} g/dL {$hbContext}; standar kelayakan PMI adalah ".self::HB_MIN.'–'.self::HB_MAX.' g/dL.'],
            ['weight', 30, "Berat badan {$v['weight']} kg belum mencapai batas minimal keselamatan donor (≥ ".self::WEIGHT_MIN_350ML.' kg).'],
            ['temp', 7, "Suhu tubuh {$v['temp']} °C di luar rentang normal (".self::TEMP_MIN.'–'.self::TEMP_MAX.' °C).'],
            ['pulse', 7, "Denyut nadi {$v['pulse']} bpm di luar rentang normal (".self::PULSE_MIN.'–'.self::PULSE_MAX.' bpm).'],
            ['arm', 14, 'Area kulit lengan venipunktur (fossa cubiti) tidak bebas luka, ruam, atau tanda infeksi.'],
        ];

        $reasons = [];
        $suggestedDays = 0;
        foreach ($rules as [$key, $days, $message]) {
            if (! $flags[$key]) {
                $reasons[] = $message;
                $suggestedDays = max($suggestedDays, $days);
            }
        }

        return ['flags' => $flags, 'reasons' => $reasons, 'suggested_days' => $suggestedDays];
    }

    /**
     * @return array{passed: bool, value_label: string, note: string, reasons: array<int, string>, deferred_until: Carbon|null}
     */
    private function evaluateRecoveryInterval(?User $donor): array
    {
        if ($donor === null || $donor->last_donated_at === null) {
            return [
                'passed' => true,
                'value_label' => 'Belum Ada / Perdana',
                'note' => 'Memenuhi jeda pemulihan minimal 60 hari.',
                'reasons' => [],
                'deferred_until' => null,
            ];
        }

        $lastLabel = $donor->last_donated_at->translatedFormat('d M Y');
        $daysSinceLast = (int) $donor->last_donated_at->diffInDays(today(), false);

        if ($daysSinceLast >= self::MIN_RECOVERY_DAYS) {
            return [
                'passed' => true,
                'value_label' => $lastLabel,
                'note' => 'Memenuhi jeda pemulihan minimal 60 hari.',
                'reasons' => [],
                'deferred_until' => null,
            ];
        }

        $eligibleDate = $donor->last_donated_at->copy()->addDays(self::MIN_RECOVERY_DAYS);

        return [
            'passed' => false,
            'value_label' => $lastLabel,
            'note' => 'Baru '.$daysSinceLast.' hari sejak donasi terakhir (layak mulai '.$eligibleDate->translatedFormat('d M Y').').',
            'reasons' => ['Jeda pemulihan antar-donasi belum mencapai 60 hari (terakhir donor '.$lastLabel.').'],
            'deferred_until' => $eligibleDate,
        ];
    }

    /**
     * @param  array{systolic: int, diastolic: int, hb: float, weight: float, temp: float, pulse: int, arm_healthy: bool}  $v
     * @param  array<string, bool>  $flags
     * @param  array<string, mixed>  $interval
     * @return array<int, array{key: string, label: string, value: string, range: string, passed: bool, note: string}>
     */
    private function buildVitalChecks(array $v, array $flags, array $interval): array
    {
        $weightNote = ! $flags['weight']
            ? 'Di bawah batas berat minimal 45 kg.'
            : ($v['weight'] >= self::WEIGHT_MIN_450ML ? 'Layak kantong 350 ml atau 450 ml.' : 'Layak kantong 350 ml.');

        return [
            ['key' => 'blood_pressure', 'label' => 'Tekanan Darah (Tensi)', 'value' => "{$v['systolic']}/{$v['diastolic']} mmHg", 'range' => self::SYSTOLIC_MIN.'–'.self::SYSTOLIC_MAX.' / '.self::DIASTOLIC_MIN.'–'.self::DIASTOLIC_MAX.' mmHg', 'passed' => $flags['bp'], 'note' => $flags['bp'] ? 'Stabil dalam batas aman.' : 'Di luar ambang aman tensi pra-donor.'],
            ['key' => 'hemoglobin', 'label' => 'Kadar Hemoglobin (Hb)', 'value' => number_format($v['hb'], 1).' g/dL', 'range' => number_format(self::HB_MIN, 1).'–'.number_format(self::HB_MAX, 1).' g/dL', 'passed' => $flags['hb'], 'note' => $flags['hb'] ? 'Kadar Hb memenuhi syarat.' : 'Tidak memenuhi rentang Hb donor.'],
            ['key' => 'weight', 'label' => 'Berat Badan', 'value' => number_format($v['weight'], 1).' kg', 'range' => '≥ 45.0 kg (≥ 50 kg untuk 450 ml)', 'passed' => $flags['weight'], 'note' => $weightNote],
            ['key' => 'temperature', 'label' => 'Suhu Tubuh', 'value' => number_format($v['temp'], 1).' °C', 'range' => number_format(self::TEMP_MIN, 1).'–'.number_format(self::TEMP_MAX, 1).' °C', 'passed' => $flags['temp'], 'note' => $flags['temp'] ? 'Afebris / suhu normal.' : 'Terdapat indikasi demam atau hipotermia.'],
            ['key' => 'pulse', 'label' => 'Denyut Nadi', 'value' => "{$v['pulse']} bpm", 'range' => self::PULSE_MIN.'–'.self::PULSE_MAX.' bpm', 'passed' => $flags['pulse'], 'note' => $flags['pulse'] ? 'Irama & frekuensi nadi normal.' : 'Bradikardia / takikardia di luar batas.'],
            ['key' => 'arm_skin', 'label' => 'Kondisi Kulit Lengan', 'value' => $v['arm_healthy'] ? 'Bersih & Sehat' : 'Ada Kelainan / Luka', 'range' => 'Bebas lesi & infeksi', 'passed' => $flags['arm'], 'note' => $flags['arm'] ? 'Siap tindakan aseptik venipunktur.' : 'Kontraindikasi sementara lokasi tusukan.'],
            ['key' => 'recovery_interval', 'label' => 'Jeda Donasi Terakhir', 'value' => (string) $interval['value_label'], 'range' => '≥ 60 hari sejak donasi terakhir', 'passed' => (bool) $interval['passed'], 'note' => (string) $interval['note']],
        ];
    }

    /**
     * @param  array<string, mixed>  $ctx
     * @return array<string, mixed>
     */
    private function resolveVerdict(array $ctx, ?string $manualDeferralType): array
    {
        $reasons = $ctx['reasons'];

        if ($manualDeferralType === PhysicalExaminationStatus::DEFERRED_PERMANENT->value) {
            $reasons = $reasons !== [] ? $reasons : ['Penundaan permanen ditetapkan berdasarkan evaluasi klinis dokter/petugas kesehatan UDD.'];

            return [
                'eligibility_status' => PhysicalExaminationStatus::DEFERRED_PERMANENT,
                'recommended_bag_volume_ml' => null,
                'deferral_reasons' => $reasons,
                'deferred_until' => null,
                'vital_checks' => $ctx['vital_checks'],
            ];
        }

        if ($reasons !== []) {
            $deferredUntil = $ctx['deferred_until']
                ?? ($ctx['suggested_days'] > 0 ? today()->addDays((int) $ctx['suggested_days']) : null);

            return [
                'eligibility_status' => PhysicalExaminationStatus::DEFERRED_TEMPORARY,
                'recommended_bag_volume_ml' => null,
                'deferral_reasons' => $reasons,
                'deferred_until' => $deferredUntil,
                'vital_checks' => $ctx['vital_checks'],
            ];
        }

        return [
            'eligibility_status' => PhysicalExaminationStatus::ELIGIBLE,
            'recommended_bag_volume_ml' => $ctx['weight'] >= self::WEIGHT_MIN_450ML ? 450 : 350,
            'deferral_reasons' => [],
            'deferred_until' => null,
            'vital_checks' => $ctx['vital_checks'],
        ];
    }
}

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
        $systolic = (int) ($vitals['systolic_bp'] ?? 0);
        $diastolic = (int) ($vitals['diastolic_bp'] ?? 0);
        $hb = round((float) ($vitals['hemoglobin_level'] ?? 0), 1);
        $weight = round((float) ($vitals['weight_kg'] ?? 0), 1);
        $temp = round((float) ($vitals['body_temperature_c'] ?? 36.6), 1);
        $pulse = (int) ($vitals['pulse_bpm'] ?? 78);
        $armHealthy = (bool) ($vitals['arm_skin_healthy'] ?? true);

        $deferralReasons = [];
        $suggestedDeferralDays = 0;

        $bpValid = $systolic >= self::SYSTOLIC_MIN
            && $systolic <= self::SYSTOLIC_MAX
            && $diastolic >= self::DIASTOLIC_MIN
            && $diastolic <= self::DIASTOLIC_MAX
            && $diastolic < $systolic;

        if (! $bpValid) {
            $deferralReasons[] = "Tekanan darah {$systolic}/{$diastolic} mmHg berada di luar rentang aman PMI (".self::SYSTOLIC_MIN.'–'.self::SYSTOLIC_MAX.' / '.self::DIASTOLIC_MIN.'–'.self::DIASTOLIC_MAX.' mmHg).';
            $suggestedDeferralDays = max($suggestedDeferralDays, 7);
        }

        $hbValid = $hb >= self::HB_MIN && $hb <= self::HB_MAX;
        if (! $hbValid) {
            $hbContext = $hb < self::HB_MIN ? 'terlalu rendah (indikasi anemia ringan/sedang)' : 'melebihi ambang atas aman (indikasi polisitemia)';
            $deferralReasons[] = "Kadar Hemoglobin {$hb} g/dL {$hbContext}; standar kelayakan PMI adalah ".self::HB_MIN.'–'.self::HB_MAX.' g/dL.';
            $suggestedDeferralDays = max($suggestedDeferralDays, 14);
        }

        $weightValid = $weight >= self::WEIGHT_MIN_350ML;
        if (! $weightValid) {
            $deferralReasons[] = "Berat badan {$weight} kg belum mencapai batas minimal keselamatan donor (≥ ".self::WEIGHT_MIN_350ML.' kg).';
            $suggestedDeferralDays = max($suggestedDeferralDays, 30);
        }

        $tempValid = $temp >= self::TEMP_MIN && $temp <= self::TEMP_MAX;
        if (! $tempValid) {
            $deferralReasons[] = "Suhu tubuh {$temp} °C di luar rentang normal (".self::TEMP_MIN.'–'.self::TEMP_MAX.' °C).';
            $suggestedDeferralDays = max($suggestedDeferralDays, 7);
        }

        $pulseValid = $pulse >= self::PULSE_MIN && $pulse <= self::PULSE_MAX;
        if (! $pulseValid) {
            $deferralReasons[] = "Denyut nadi {$pulse} bpm di luar rentang normal (".self::PULSE_MIN.'–'.self::PULSE_MAX.' bpm).';
            $suggestedDeferralDays = max($suggestedDeferralDays, 7);
        }

        if (! $armHealthy) {
            $deferralReasons[] = 'Area kulit lengan venipunktur (fossa cubiti) tidak bebas luka, ruam, atau tanda infeksi.';
            $suggestedDeferralDays = max($suggestedDeferralDays, 14);
        }

        $intervalValid = true;
        $intervalNote = 'Memenuhi jeda pemulihan minimal 60 hari.';
        $deferredUntil = null;

        if ($donor !== null && $donor->last_donated_at !== null) {
            $daysSinceLast = (int) $donor->last_donated_at->diffInDays(today(), false);
            if ($daysSinceLast < self::MIN_RECOVERY_DAYS) {
                $intervalValid = false;
                $eligibleDate = $donor->last_donated_at->copy()->addDays(self::MIN_RECOVERY_DAYS);
                $intervalNote = 'Baru '.$daysSinceLast.' hari sejak donasi terakhir (layak mulai '.$eligibleDate->translatedFormat('d M Y').').';
                $deferralReasons[] = 'Jeda pemulihan antar-donasi belum mencapai 60 hari (terakhir donor '.$donor->last_donated_at->translatedFormat('d M Y').').';
                $deferredUntil = $eligibleDate;
            }
        }

        $vitalChecks = [
            [
                'key' => 'blood_pressure',
                'label' => 'Tekanan Darah (Tensi)',
                'value' => "{$systolic}/{$diastolic} mmHg",
                'range' => self::SYSTOLIC_MIN.'–'.self::SYSTOLIC_MAX.' / '.self::DIASTOLIC_MIN.'–'.self::DIASTOLIC_MAX.' mmHg',
                'passed' => $bpValid,
                'note' => $bpValid ? 'Stabil dalam batas aman.' : 'Di luar ambang aman tensi pra-donor.',
            ],
            [
                'key' => 'hemoglobin',
                'label' => 'Kadar Hemoglobin (Hb)',
                'value' => number_format($hb, 1).' g/dL',
                'range' => number_format(self::HB_MIN, 1).'–'.number_format(self::HB_MAX, 1).' g/dL',
                'passed' => $hbValid,
                'note' => $hbValid ? 'Kadar Hb memenuhi syarat.' : 'Tidak memenuhi rentang Hb donor.',
            ],
            [
                'key' => 'weight',
                'label' => 'Berat Badan',
                'value' => number_format($weight, 1).' kg',
                'range' => '≥ 45.0 kg (≥ 50 kg untuk 450 ml)',
                'passed' => $weightValid,
                'note' => $weightValid
                    ? ($weight >= self::WEIGHT_MIN_450ML ? 'Layak kantong 350 ml atau 450 ml.' : 'Layak kantong 350 ml.')
                    : 'Di bawah batas berat minimal 45 kg.',
            ],
            [
                'key' => 'temperature',
                'label' => 'Suhu Tubuh',
                'value' => number_format($temp, 1).' °C',
                'range' => number_format(self::TEMP_MIN, 1).'–'.number_format(self::TEMP_MAX, 1).' °C',
                'passed' => $tempValid,
                'note' => $tempValid ? 'Afebris / suhu normal.' : 'Terdapat indikasi demam atau hipotermia.',
            ],
            [
                'key' => 'pulse',
                'label' => 'Denyut Nadi',
                'value' => "{$pulse} bpm",
                'range' => self::PULSE_MIN.'–'.self::PULSE_MAX.' bpm',
                'passed' => $pulseValid,
                'note' => $pulseValid ? 'Irama & frekuensi nadi normal.' : 'Bradikardia / takikardia di luar batas.',
            ],
            [
                'key' => 'arm_skin',
                'label' => 'Kondisi Kulit Lengan',
                'value' => $armHealthy ? 'Bersih & Sehat' : 'Ada Kelainan / Luka',
                'range' => 'Bebas lesi & infeksi',
                'passed' => $armHealthy,
                'note' => $armHealthy ? 'Siap tindakan aseptik venipunktur.' : 'Kontraindikasi sementara lokasi tusukan.',
            ],
            [
                'key' => 'recovery_interval',
                'label' => 'Jeda Donasi Terakhir',
                'value' => $donor?->last_donated_at ? $donor->last_donated_at->translatedFormat('d M Y') : 'Belum Ada / Perdana',
                'range' => '≥ 60 hari sejak donasi terakhir',
                'passed' => $intervalValid,
                'note' => $intervalNote,
            ],
        ];

        if ($manualDeferralType === PhysicalExaminationStatus::DEFERRED_PERMANENT->value) {
            if ($deferralReasons === []) {
                $deferralReasons[] = 'Penundaan permanen ditetapkan berdasarkan evaluasi klinis dokter/petugas kesehatan UDD.';
            }

            return [
                'eligibility_status' => PhysicalExaminationStatus::DEFERRED_PERMANENT,
                'recommended_bag_volume_ml' => null,
                'deferral_reasons' => $deferralReasons,
                'deferred_until' => null,
                'vital_checks' => $vitalChecks,
            ];
        }

        if ($deferralReasons !== []) {
            if ($deferredUntil === null && $suggestedDeferralDays > 0) {
                $deferredUntil = today()->addDays($suggestedDeferralDays);
            }

            return [
                'eligibility_status' => PhysicalExaminationStatus::DEFERRED_TEMPORARY,
                'recommended_bag_volume_ml' => null,
                'deferral_reasons' => $deferralReasons,
                'deferred_until' => $deferredUntil,
                'vital_checks' => $vitalChecks,
            ];
        }

        $recommendedVolume = $weight >= self::WEIGHT_MIN_450ML ? 450 : 350;

        return [
            'eligibility_status' => PhysicalExaminationStatus::ELIGIBLE,
            'recommended_bag_volume_ml' => $recommendedVolume,
            'deferral_reasons' => [],
            'deferred_until' => null,
            'vital_checks' => $vitalChecks,
        ];
    }
}

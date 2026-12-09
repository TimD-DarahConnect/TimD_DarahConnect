<?php

namespace Database\Seeders;

use App\Enums\PhysicalExaminationStatus;
use App\Models\DonorBooking;
use App\Models\Facility;
use App\Models\PhysicalExamination;
use App\Models\User;
use Illuminate\Database\Seeder;

class ClinicalDonationSeeder extends Seeder
{
    /**
     * Seed realistic pre-donor physical examination records (eligible & temporarily deferred)
     * so UDD clinical queues and operational metrics display authentic clinical data immediately.
     */
    public function run(): void
    {
        $uddBandung = Facility::where('code', 'UDD-BDG-01')->first() ?? Facility::udd()->first();
        $examiner = User::where('email', 'udd.bandung@darahconnect.id')->first();
        $volunteer = User::where('email', 'relawan.bandung@darahconnect.id')->first();
        $donor = User::where('email', 'pendonor@darahconnect.id')->first();

        if (! $uddBandung || ! $examiner) {
            return;
        }

        $seedBooking = DonorBooking::where('booking_code', 'DC-BKG-SEED01')->first();

        if ($volunteer) {
            PhysicalExamination::updateOrCreate(
                ['exam_code' => 'DC-EXM-SEED01'],
                [
                    'facility_id' => $uddBandung->id,
                    'examiner_id' => $examiner->id,
                    'donor_id' => $volunteer->id,
                    'donor_booking_id' => $seedBooking?->id,
                    'donor_commitment_id' => null,
                    'checkin_channel' => $seedBooking
                        ? PhysicalExamination::CHANNEL_BOOKING_QR
                        : PhysicalExamination::CHANNEL_WALK_IN,
                    'systolic_bp' => 118,
                    'diastolic_bp' => 76,
                    'hemoglobin_level' => 14.2,
                    'weight_kg' => 64.0,
                    'body_temperature_c' => 36.5,
                    'pulse_bpm' => 74,
                    'arm_skin_healthy' => true,
                    'eligibility_status' => PhysicalExaminationStatus::ELIGIBLE->value,
                    'recommended_bag_volume_ml' => 450,
                    'deferral_reasons' => [],
                    'deferred_until' => null,
                    'clinical_notes' => 'Kondisi umum baik, hidrasi cukup, vena kubiti kanan jelas dan siap flebotomi.',
                    'examined_at' => now()->subHours(2),
                ]
            );
        }

        if ($donor) {
            PhysicalExamination::updateOrCreate(
                ['exam_code' => 'DC-EXM-SEED02'],
                [
                    'facility_id' => $uddBandung->id,
                    'examiner_id' => $examiner->id,
                    'donor_id' => $donor->id,
                    'donor_booking_id' => null,
                    'donor_commitment_id' => null,
                    'checkin_channel' => PhysicalExamination::CHANNEL_WALK_IN,
                    'systolic_bp' => 114,
                    'diastolic_bp' => 74,
                    'hemoglobin_level' => 11.4,
                    'weight_kg' => 68.0,
                    'body_temperature_c' => 36.7,
                    'pulse_bpm' => 80,
                    'arm_skin_healthy' => true,
                    'eligibility_status' => PhysicalExaminationStatus::DEFERRED_TEMPORARY->value,
                    'recommended_bag_volume_ml' => null,
                    'deferral_reasons' => [
                        'Kadar Hemoglobin 11.4 g/dL terlalu rendah (indikasi anemia ringan/sedang); standar kelayakan PMI adalah 12.5–17.0 g/dL.',
                    ],
                    'deferred_until' => today()->addDays(14)->toDateString(),
                    'clinical_notes' => 'Disarankan istirahat cukup dan konsumsi makanan kaya zat besi sebelum kembali kontrol 14 hari mendatang.',
                    'examined_at' => now()->subDays(1),
                ]
            );
        }
    }
}

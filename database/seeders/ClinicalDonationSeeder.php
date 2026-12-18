<?php

namespace Database\Seeders;

use App\Enums\BloodComponent;
use App\Enums\BloodDonationStatus;
use App\Enums\BloodType;
use App\Enums\ImltdOutcome;
use App\Enums\PhysicalExaminationStatus;
use App\Enums\Rhesus;
use App\Models\BloodDonation;
use App\Models\DonorBooking;
use App\Models\Facility;
use App\Models\ImltdScreening;
use App\Models\PhysicalExamination;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class ClinicalDonationSeeder extends Seeder
{
    /**
     * Seed realistic pre-donor physical examination, phlebotomy collection, and IMLTD lab screening records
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

            // Eligible exam paired with a phlebotomy bag awaiting IMLTD lab screening
            $completedExam = PhysicalExamination::updateOrCreate(
                ['exam_code' => 'DC-EXM-SEED03'],
                [
                    'facility_id' => $uddBandung->id,
                    'examiner_id' => $examiner->id,
                    'donor_id' => $donor->id,
                    'donor_booking_id' => null,
                    'donor_commitment_id' => null,
                    'checkin_channel' => PhysicalExamination::CHANNEL_WALK_IN,
                    'systolic_bp' => 122,
                    'diastolic_bp' => 78,
                    'hemoglobin_level' => 14.8,
                    'weight_kg' => 68.0,
                    'body_temperature_c' => 36.6,
                    'pulse_bpm' => 72,
                    'arm_skin_healthy' => true,
                    'eligibility_status' => PhysicalExaminationStatus::ELIGIBLE->value,
                    'recommended_bag_volume_ml' => 450,
                    'deferral_reasons' => [],
                    'deferred_until' => null,
                    'clinical_notes' => 'Tanda vital optimal, lolos skrining fisik pra-donor untuk penyadapan 450 ml.',
                    'examined_at' => now()->subDays(2)->subHour(),
                ]
            );

            if (Schema::hasTable('blood_donations')) {
                BloodDonation::updateOrCreate(
                    ['donation_code' => 'DC-DON-SEED01'],
                    [
                        'bag_barcode' => 'DC-FLB-SEED01',
                        'physical_examination_id' => $completedExam->id,
                        'facility_id' => $uddBandung->id,
                        'donor_id' => $donor->id,
                        'phlebotomist_id' => $examiner->id,
                        'blood_type' => $donor->blood_type?->value ?? BloodType::O->value,
                        'rhesus' => $donor->rhesus?->value ?? Rhesus::POSITIVE->value,
                        'component_type' => BloodComponent::PRC->value,
                        'bag_type' => BloodDonation::BAG_TRIPLE,
                        'volume_ml' => 450,
                        'venipuncture_arm' => 'left',
                        'duration_minutes' => 9,
                        'donor_reaction' => BloodDonation::REACTION_NONE,
                        'reaction_notes' => 'Aliran darah lancar tanpa komplikasi, pendonor beristirahat 15 menit dan menerima suplemen zat besi.',
                        'status' => BloodDonationStatus::AWAITING_IMLTD->value,
                        'collected_at' => now()->subDays(2),
                    ]
                );

                // Seed a second phlebotomy bag that has already passed 4-parameter IMLTD lab screening (ready for inventory intake)
                if (Schema::hasTable('imltd_screenings')) {
                    $clearedExam = PhysicalExamination::updateOrCreate(
                        ['exam_code' => 'DC-EXM-SEED04'],
                        [
                            'facility_id' => $uddBandung->id,
                            'examiner_id' => $examiner->id,
                            'donor_id' => $volunteer?->id ?? $donor->id,
                            'donor_booking_id' => null,
                            'donor_commitment_id' => null,
                            'checkin_channel' => PhysicalExamination::CHANNEL_WALK_IN,
                            'systolic_bp' => 116,
                            'diastolic_bp' => 74,
                            'hemoglobin_level' => 13.9,
                            'weight_kg' => 64.0,
                            'body_temperature_c' => 36.4,
                            'pulse_bpm' => 70,
                            'arm_skin_healthy' => true,
                            'eligibility_status' => PhysicalExaminationStatus::ELIGIBLE->value,
                            'recommended_bag_volume_ml' => 350,
                            'deferral_reasons' => [],
                            'deferred_until' => null,
                            'clinical_notes' => 'Layak flebotomi 350 ml.',
                            'examined_at' => now()->subDays(3)->subHour(),
                        ]
                    );

                    $clearedDonor = $volunteer ?? $donor;
                    $clearedDonation = BloodDonation::updateOrCreate(
                        ['donation_code' => 'DC-DON-SEED02'],
                        [
                            'bag_barcode' => 'DC-FLB-SEED02',
                            'physical_examination_id' => $clearedExam->id,
                            'facility_id' => $uddBandung->id,
                            'donor_id' => $clearedDonor->id,
                            'phlebotomist_id' => $examiner->id,
                            'blood_type' => $clearedDonor->blood_type?->value ?? BloodType::O->value,
                            'rhesus' => $clearedDonor->rhesus?->value ?? Rhesus::POSITIVE->value,
                            'component_type' => BloodComponent::PRC->value,
                            'bag_type' => BloodDonation::BAG_DOUBLE,
                            'volume_ml' => 350,
                            'venipuncture_arm' => 'right',
                            'duration_minutes' => 8,
                            'donor_reaction' => BloodDonation::REACTION_NONE,
                            'reaction_notes' => 'Penyadapan berjalan normal.',
                            'status' => BloodDonationStatus::IMLTD_CLEARED->value,
                            'collected_at' => now()->subDays(3),
                        ]
                    );

                    ImltdScreening::updateOrCreate(
                        ['lab_ref_code' => 'IMLTD-SEED-001'],
                        [
                            'blood_donation_id' => $clearedDonation->id,
                            'facility_id' => $uddBandung->id,
                            'analyst_id' => $examiner->id,
                            'test_method' => ImltdScreening::METHOD_CHLIA_ELISA,
                            'hiv_result' => ImltdScreening::RESULT_NON_REACTIVE,
                            'hbsag_result' => ImltdScreening::RESULT_NON_REACTIVE,
                            'hcv_result' => ImltdScreening::RESULT_NON_REACTIVE,
                            'syphilis_result' => ImltdScreening::RESULT_NON_REACTIVE,
                            'outcome' => ImltdOutcome::CLEARED->value,
                            'reactive_parameters' => [],
                            'disposal_protocol_code' => null,
                            'lab_notes' => 'Seluruh 4 parameter IMLTD (HIV, HBsAg, Anti-HCV, Sifilis) Non-Reaktif metode ChLIA. Kantong aman diteruskan ke kulkas inventori.',
                            'screened_at' => now()->subDays(2)->subHours(18),
                        ]
                    );
                }
            }
        }
    }
}

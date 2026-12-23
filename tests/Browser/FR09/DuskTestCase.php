<?php

namespace Tests\Browser\FR09;

use App\Enums\BloodComponent;
use App\Enums\BloodDonationStatus;
use App\Enums\BloodType;
use App\Enums\BloodUnitStatus;
use App\Enums\InventoryMutationType;
use App\Enums\Rhesus;
use App\Enums\UserRole;
use App\Models\BloodDonation;
use App\Models\BloodUnit;
use App\Models\Facility;
use App\Models\InventoryMutation;
use App\Models\InventoryThreshold;
use App\Models\PhysicalExamination;
use App\Models\Region;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\Browser\FR03\DuskTestCase as BaseFR03DuskTestCase;

abstract class DuskTestCase extends BaseFR03DuskTestCase
{
    protected Region $otherRegion;

    protected Facility $otherUddFacility;

    protected User $otherUddStaff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->otherRegion = Region::create([
            'code' => '3171',
            'province_name' => 'DKI Jakarta',
            'name' => 'Kota Jakarta Pusat',
            'latitude' => -6.1864860,
            'longitude' => 106.8340910,
        ]);

        $this->otherUddFacility = Facility::create([
            'region_id' => $this->otherRegion->id,
            'code' => 'UDD-JKT-01',
            'name' => 'UDD PMI Provinsi DKI Jakarta',
            'type' => Facility::TYPE_UDD,
            'address' => 'Jl. Kramat Raya No. 47, Jakarta Pusat',
            'phone' => '0213906666',
            'operating_hours' => '24 Jam',
            'latitude' => -6.1864860,
            'longitude' => 106.8340910,
            'is_active' => true,
        ]);

        $this->otherUddStaff = User::create([
            'name' => 'dr. Hendra Wijaya (Petugas UDD Jakarta)',
            'email' => 'udd.jakarta@darahconnect.id',
            'password' => Hash::make('Password123'),
            'role' => UserRole::PETUGAS_UDD->value,
            'phone' => '081100000099',
            'region_id' => $this->otherRegion->id,
            'facility_id' => $this->otherUddFacility->id,
            'is_active' => true,
        ]);
    }

    /**
     * Helper untuk membuat data kantong darah di inventori kulkas UDD.
     *
     * @param  array<string, mixed>  $overrides
     */
    protected function createBloodUnit(array $overrides = []): BloodUnit
    {
        $collectionDate = today()->subDays(3)->toDateString();
        $expiresAt = today()->addDays(39)->toDateString();

        return BloodUnit::create(array_merge([
            'bag_barcode' => 'DC-BAG-'.strtoupper(substr(md5(uniqid('', true)), 0, 8)),
            'facility_id' => $this->uddFacility->id,
            'recorded_by' => $this->uddStaff->id,
            'blood_type' => BloodType::O->value,
            'rhesus' => Rhesus::POSITIVE->value,
            'component_type' => BloodComponent::PRC->value,
            'volume_ml' => 250,
            'collection_date' => $collectionDate,
            'expires_at' => $expiresAt,
            'storage_unit_code' => 'REF-PRC-01 / Rak A1',
            'storage_temperature_c' => 4.0,
            'imltd_lab_ref' => 'IMLTD-BDG-2026-'.rand(1000, 9999),
            'status' => BloodUnitStatus::AVAILABLE->value,
            'stored_at' => now(),
        ], $overrides));
    }

    /**
     * Helper untuk membuat catatan mutasi inventori.
     *
     * @param  array<string, mixed>  $overrides
     */
    protected function createInventoryMutation(BloodUnit $unit, array $overrides = []): InventoryMutation
    {
        return InventoryMutation::create(array_merge([
            'blood_unit_id' => $unit->id,
            'facility_id' => $unit->facility_id,
            'performed_by' => $this->uddStaff->id,
            'mutation_type' => InventoryMutationType::PATIENT_TRANSFUSION->value,
            'previous_status' => BloodUnitStatus::AVAILABLE->value,
            'new_status' => BloodUnitStatus::DISPENSED->value,
            'recipient_name' => 'Tn. Budi Santoso (IGD RSHS)',
            'reference_code' => 'BAST-TEST-001',
            'handover_temperature_c' => 4.2,
            'reason_notes' => 'Pengeluaran transfusi pasien darurat.',
            'mutated_at' => now(),
        ], $overrides));
    }

    /**
     * Helper untuk mengatur ambang batas minimum stok kritis.
     */
    protected function createInventoryThreshold(
        BloodType $bloodType,
        Rhesus $rhesus,
        BloodComponent $component,
        int $minimumSafe,
        int $warningBuffer
    ): InventoryThreshold {
        return InventoryThreshold::updateOrCreate(
            [
                'facility_id' => $this->uddFacility->id,
                'blood_type' => $bloodType->value,
                'rhesus' => $rhesus->value,
                'component_type' => $component->value,
            ],
            [
                'minimum_safe_bags' => $minimumSafe,
                'warning_buffer_bags' => $warningBuffer,
                'updated_by' => $this->uddStaff->id,
            ]
        );
    }

    /**
     * Helper untuk membuat data donasi darah (flebotomi) beserta pemeriksaan fisiknya.
     *
     * @param  array<string, mixed>  $overrides
     */
    protected function createBloodDonation(array $overrides = []): BloodDonation
    {
        $exam = PhysicalExamination::create([
            'exam_code' => 'EXM-'.strtoupper(substr(md5(uniqid('', true)), 0, 8)),
            'facility_id' => $this->uddFacility->id,
            'examiner_id' => $this->uddStaff->id,
            'donor_id' => $this->donorUser->id,
            'systolic_bp' => 120,
            'diastolic_bp' => 80,
            'hemoglobin_level' => 14.2,
            'weight_kg' => 65.0,
            'body_temperature_c' => 36.6,
            'pulse_bpm' => 76,
            'arm_skin_healthy' => true,
            'eligibility_status' => 'eligible',
            'recommended_bag_volume_ml' => 350,
            'examined_at' => now()->subHours(2),
        ]);

        return BloodDonation::create(array_merge([
            'physical_examination_id' => $exam->id,
            'facility_id' => $this->uddFacility->id,
            'donor_id' => $this->donorUser->id,
            'phlebotomist_id' => $this->uddStaff->id,
            'blood_type' => BloodType::O->value,
            'rhesus' => Rhesus::POSITIVE->value,
            'component_type' => BloodComponent::PRC->value,
            'volume_ml' => 250,
            'status' => BloodDonationStatus::IMLTD_CLEARED->value,
            'collected_at' => now()->subHour(),
        ], $overrides));
    }
}

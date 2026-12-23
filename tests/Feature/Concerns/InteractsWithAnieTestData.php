<?php

namespace Tests\Feature\Concerns;

use App\Enums\BastHandoverStatus;
use App\Enums\BloodComponent;
use App\Enums\BloodRequestStatus;
use App\Enums\BloodType;
use App\Enums\BloodUnitStatus;
use App\Enums\CrossmatchResult;
use App\Enums\Rhesus;
use App\Enums\UrgencyLevel;
use App\Enums\UserRole;
use App\Models\BastHandover;
use App\Models\BloodRequest;
use App\Models\BloodUnit;
use App\Models\CrossmatchTest;
use App\Models\Facility;
use App\Models\Region;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

trait InteractsWithAnieTestData
{
    use RefreshDatabase;

    protected Region $region;
    protected Facility $uddFacility;
    protected Facility $hospitalFacility;
    protected Facility $otherHospitalFacility;
    protected User $hospitalStaff;
    protected User $otherHospitalStaff;
    protected User $uddStaff;
    protected User $donorUser;
    protected User $seekerUser;
    protected User $otherSeekerUser;

    /**
     * Force isolated SQLite in-memory database so tests never touch local MySQL data.
     */
    public function createApplication()
    {
        putenv('DB_CONNECTION=sqlite');
        putenv('DB_DATABASE=:memory:');
        $_ENV['DB_CONNECTION'] = 'sqlite';
        $_ENV['DB_DATABASE'] = ':memory:';
        $_SERVER['DB_CONNECTION'] = 'sqlite';
        $_SERVER['DB_DATABASE'] = ':memory:';

        $app = parent::createApplication();

        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite.database', ':memory:');

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->region = Region::create([
            'code' => '3273',
            'province_name' => 'Jawa Barat',
            'name' => 'Kota Bandung',
            'latitude' => -6.9174639,
            'longitude' => 107.6191228,
        ]);

        $this->uddFacility = Facility::create([
            'region_id' => $this->region->id,
            'code' => 'UDD-BDG-01',
            'name' => 'UDD PMI Kota Bandung',
            'type' => Facility::TYPE_UDD,
            'address' => 'Jl. Aceh No. 79, Kota Bandung',
            'phone' => '0224207052',
            'operating_hours' => '24 Jam',
            'latitude' => -6.9083000,
            'longitude' => 107.6186000,
            'is_active' => true,
        ]);

        $this->hospitalFacility = Facility::create([
            'region_id' => $this->region->id,
            'code' => 'RS-BDG-01',
            'name' => 'RSUP Dr. Hasan Sadikin Bandung',
            'type' => Facility::TYPE_HOSPITAL,
            'address' => 'Jl. Pasteur No. 38, Kota Bandung',
            'phone' => '0222034953',
            'operating_hours' => '24 Jam',
            'latitude' => -6.8969000,
            'longitude' => 107.5993000,
            'is_active' => true,
        ]);

        $this->otherHospitalFacility = Facility::create([
            'region_id' => $this->region->id,
            'code' => 'RS-BDG-02',
            'name' => 'RS Santo Borromeus Bandung',
            'type' => Facility::TYPE_HOSPITAL,
            'address' => 'Jl. Ir. H. Juanda No. 100, Kota Bandung',
            'phone' => '0222552000',
            'operating_hours' => '24 Jam',
            'latitude' => -6.8938000,
            'longitude' => 107.6134000,
            'is_active' => true,
        ]);

        $password = Hash::make('Password123');

        $this->hospitalStaff = User::create([
            'name' => 'dr. Maya Kusuma (BDRS RSHS)',
            'email' => 'bdrs.rshs@darahconnect.id',
            'password' => $password,
            'role' => UserRole::PETUGAS_RS->value,
            'phone' => '081100000004',
            'region_id' => $this->region->id,
            'facility_id' => $this->hospitalFacility->id,
            'is_active' => true,
        ]);

        $this->otherHospitalStaff = User::create([
            'name' => 'dr. Hendra Wijaya (BDRS Borromeus)',
            'email' => 'bdrs.borromeus@darahconnect.id',
            'password' => $password,
            'role' => UserRole::PETUGAS_RS->value,
            'phone' => '081100000099',
            'region_id' => $this->region->id,
            'facility_id' => $this->otherHospitalFacility->id,
            'is_active' => true,
        ]);

        $this->uddStaff = User::create([
            'name' => 'dr. Ratna Kusuma (Petugas UDD)',
            'email' => 'udd.bandung@darahconnect.id',
            'password' => $password,
            'role' => UserRole::PETUGAS_UDD->value,
            'phone' => '081100000002',
            'region_id' => $this->region->id,
            'facility_id' => $this->uddFacility->id,
            'is_active' => true,
        ]);

        $this->donorUser = User::create([
            'name' => 'Dimas Aditya (Pendonor)',
            'email' => 'pendonor@darahconnect.id',
            'password' => $password,
            'role' => UserRole::PENDONOR->value,
            'phone' => '081211110005',
            'region_id' => $this->region->id,
            'blood_type' => BloodType::O->value,
            'rhesus' => Rhesus::POSITIVE->value,
            'gender' => 'L',
            'birth_date' => '1999-08-17',
            'weight_kg' => 68,
            'latitude' => -6.8914800,
            'longitude' => 107.6106590,
            'is_active' => true,
        ]);

        $this->seekerUser = User::create([
            'name' => 'Nadia Maharani (Pencari Darah)',
            'email' => 'pencari@darahconnect.id',
            'password' => $password,
            'role' => UserRole::PENCARI_DARAH->value,
            'phone' => '081211110006',
            'region_id' => $this->region->id,
            'is_active' => true,
        ]);

        $this->otherSeekerUser = User::create([
            'name' => 'Rizky Pratama (Pemohon Lain)',
            'email' => 'pencari.lain@darahconnect.id',
            'password' => $password,
            'role' => UserRole::PENCARI_DARAH->value,
            'phone' => '081211110099',
            'region_id' => $this->region->id,
            'is_active' => true,
        ]);
    }

    /**
     * Create an emergency blood request with safe defaults.
     *
     * @param  array<string, mixed>  $overrides
     */
    protected function createBloodRequest(array $overrides = []): BloodRequest
    {
        return BloodRequest::create(array_merge([
            'request_code' => 'DC-REQ-'.strtoupper(substr(md5(uniqid('', true)), 0, 6)),
            'requester_id' => $this->seekerUser->id,
            'facility_id' => $this->hospitalFacility->id,
            'patient_name' => 'Tn. Suryadi Kartawijaya',
            'patient_age' => 52,
            'patient_gender' => 'L',
            'patient_relationship' => 'Keluarga Inti',
            'medical_record_number' => 'RM-2026-1001',
            'ward_room' => 'Ruang HCU Bed 04',
            'clinical_diagnosis' => 'Anemia Gravis et causa Perdarahan Saluran Cerna',
            'hemoglobin_level' => 5.8,
            'blood_type' => BloodType::O->value,
            'rhesus' => Rhesus::POSITIVE->value,
            'component_type' => BloodComponent::PRC->value,
            'bags_needed' => 2,
            'bags_fulfilled' => 0,
            'urgency_level' => UrgencyLevel::CRITICAL->value,
            'needed_at' => now()->addHours(6),
            'expires_at' => now()->addHours(24),
            'doctor_name' => 'dr. Arief Budiman, Sp.PD',
            'status' => BloodRequestStatus::ACTIVE->value,
            'submitted_at' => now()->subHours(2),
            'verified_at' => now()->subHour(),
            'verified_by' => $this->uddStaff->id,
        ], $overrides));
    }

    /**
     * Create a blood inventory unit with safe defaults.
     *
     * @param  array<string, mixed>  $overrides
     */
    protected function createBloodUnit(array $overrides = []): BloodUnit
    {
        return BloodUnit::create(array_merge([
            'bag_barcode' => 'DC-BAG-'.strtoupper(substr(md5(uniqid('', true)), 0, 6)),
            'facility_id' => $this->hospitalFacility->id,
            'recorded_by' => $this->hospitalStaff->id,
            'blood_type' => BloodType::O->value,
            'rhesus' => Rhesus::POSITIVE->value,
            'component_type' => BloodComponent::PRC->value,
            'volume_ml' => 250,
            'collection_date' => today()->subDays(5)->toDateString(),
            'expires_at' => today()->addDays(30)->toDateString(),
            'storage_unit_code' => 'BDRS-PRC-01',
            'storage_temperature_c' => 4.0,
            'imltd_lab_ref' => 'IMLTD-BDG-2026-0001',
            'status' => BloodUnitStatus::AVAILABLE->value,
            'stored_at' => now()->subHours(3),
        ], $overrides));
    }

    /**
     * Create a compatible crossmatch test record by default.
     *
     * @param  array<string, mixed>  $overrides
     */
    protected function createCrossmatchTest(BloodRequest $bloodRequest, BloodUnit $bloodUnit, array $overrides = []): CrossmatchTest
    {
        return CrossmatchTest::create(array_merge([
            'crossmatch_code' => 'DC-XMT-'.strtoupper(substr(md5(uniqid('', true)), 0, 6)),
            'blood_request_id' => $bloodRequest->id,
            'blood_unit_id' => $bloodUnit->id,
            'facility_id' => $this->hospitalFacility->id,
            'tested_by' => $this->hospitalStaff->id,
            'patient_sample_code' => 'EDTA-2026-01',
            'test_method' => CrossmatchTest::METHOD_GEL_CARD,
            'abo_rh_compatible' => true,
            'major_phase' => 'negative',
            'minor_phase' => 'negative',
            'auto_control' => 'negative',
            'direct_coombs' => 'negative',
            'result' => CrossmatchResult::COMPATIBLE->value,
            'evaluation_reasons' => [],
            'lab_notes' => 'Kompatibel penuh tanpa reaksi silang.',
            'tested_at' => now()->subMinutes(20),
        ], $overrides));
    }

    /**
     * Create a digital BAST handover record by default.
     *
     * @param  array<string, mixed>  $overrides
     */
    protected function createBastHandover(CrossmatchTest $crossmatch, array $overrides = []): BastHandover
    {
        return BastHandover::create(array_merge([
            'bast_number' => 'BAST-'.now()->format('ymd').'-'.strtoupper(substr(md5(uniqid('', true)), 0, 4)),
            'crossmatch_test_id' => $crossmatch->id,
            'blood_request_id' => $crossmatch->blood_request_id,
            'blood_unit_id' => $crossmatch->blood_unit_id,
            'facility_id' => $crossmatch->facility_id,
            'handed_over_by' => $this->hospitalStaff->id,
            'recipient_name' => 'Nadia Maharani',
            'recipient_relationship' => 'Keluarga Pasien',
            'recipient_phone' => '081211110006',
            'handover_temperature_c' => 4.2,
            'bag_visual_ok' => true,
            'status' => BastHandoverStatus::ISSUED_AWAITING_SIGNATURE->value,
            'staff_signed_at' => now()->subMinutes(10),
        ], $overrides));
    }
}

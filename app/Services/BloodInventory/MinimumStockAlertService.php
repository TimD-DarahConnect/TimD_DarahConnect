<?php

namespace App\Services\BloodInventory;

use App\Enums\BloodComponent;
use App\Enums\BloodDonationStatus;
use App\Enums\BloodType;
use App\Enums\BloodUnitStatus;
use App\Enums\InventoryMutationType;
use App\Enums\Rhesus;
use App\Models\BloodDonation;
use App\Models\BloodUnit;
use App\Models\ImltdScreening;
use App\Models\InventoryMutation;
use App\Models\InventoryThreshold;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class MinimumStockAlertService
{
    /**
     * Build the real-time 8 blood group x 4 component minimum stock alert matrix,
     * near-expiry watchlist (<= 5 days), and lab-cleared IMLTD intake queue.
     *
     * @return array<string, mixed>
     */
    public function buildAlertDashboard(?int $facilityId = null): array
    {
        $availableUnits = BloodUnit::query()
            ->when($facilityId !== null, fn ($q) => $q->forFacility($facilityId))
            ->available()
            ->get(['id', 'blood_type', 'rhesus', 'component_type']);

        $nearExpiryUnits = BloodUnit::query()
            ->with('facility')
            ->when($facilityId !== null, fn ($q) => $q->forFacility($facilityId))
            ->expiringSoon()
            ->orderByFefo()
            ->get();

        // Load configured thresholds keyed by "O+|PRC"
        $thresholdMap = [];
        if (Schema::hasTable('inventory_thresholds')) {
            $thresholds = InventoryThreshold::query()
                ->when($facilityId !== null, fn ($q) => $q->forFacility($facilityId))
                ->get();

            foreach ($thresholds as $th) {
                $key = $th->blood_type->value.$th->rhesus->value.'|'.$th->component_type->value;
                $thresholdMap[$key] = [
                    'min' => (int) $th->minimum_safe_bags,
                    'warn' => (int) $th->warning_buffer_bags,
                ];
            }
        }

        // Build 8 x 4 stock alert matrix
        $matrix = [];
        $criticalAlerts = [];
        $warningAlerts = [];
        $healthyCount = 0;

        foreach (BloodType::cases() as $bt) {
            foreach (Rhesus::cases() as $rh) {
                $group = $bt->value.$rh->value;
                $rowCells = [];

                foreach (BloodComponent::cases() as $comp) {
                    $key = $group.'|'.$comp->value;
                    $defaults = self::defaultThreshold($rh, $comp);
                    $minSafe = $thresholdMap[$key]['min'] ?? $defaults['min'];
                    $warnBuf = $thresholdMap[$key]['warn'] ?? $defaults['warn'];

                    $count = $availableUnits->filter(
                        fn (BloodUnit $u): bool => $u->blood_group_label === $group && $u->component_type === $comp
                    )->count();

                    $severity = match (true) {
                        $count < $minSafe => 'critical',
                        $count <= $warnBuf => 'warning',
                        default => 'healthy',
                    };

                    $cell = [
                        'blood_type' => $bt->value,
                        'rhesus' => $rh->value,
                        'group' => $group,
                        'component' => $comp->value,
                        'available' => $count,
                        'minimum_safe' => $minSafe,
                        'warning_buffer' => $warnBuf,
                        'deficit' => max(0, $minSafe - $count),
                        'severity' => $severity,
                    ];

                    $rowCells[$comp->value] = $cell;

                    if ($severity === 'critical') {
                        $criticalAlerts[] = $cell;
                    } elseif ($severity === 'warning') {
                        $warningAlerts[] = $cell;
                    } else {
                        $healthyCount++;
                    }
                }

                $matrix[] = [
                    'group' => $group,
                    'blood_type' => $bt->value,
                    'rhesus' => $rh->value,
                    'cells' => $rowCells,
                ];
            }
        }

        // Sort critical alerts by highest deficit first
        usort($criticalAlerts, fn (array $a, array $b): int => $b['deficit'] <=> $a['deficit']);

        // Lab-cleared IMLTD donations ready to be absorbed into cold-chain blood_units
        $clearedDonations = collect();
        if (Schema::hasTable('blood_donations') && class_exists(BloodDonation::class)) {
            $clearedDonations = BloodDonation::query()
                ->with(['donor', 'facility'])
                ->when($facilityId !== null, fn ($q) => $q->forFacility($facilityId))
                ->cleared()
                ->whereNotExists(function ($sub): void {
                    $sub->select(DB::raw(1))
                        ->from('blood_units')
                        ->whereColumn('blood_units.blood_donation_id', 'blood_donations.id');
                })
                ->latest('collected_at')
                ->limit(20)
                ->get();
        }

        return [
            'matrix' => $matrix,
            'critical_alerts' => $criticalAlerts,
            'warning_alerts' => $warningAlerts,
            'near_expiry_units' => $nearExpiryUnits,
            'cleared_donations' => $clearedDonations,
            'summary' => [
                'critical_cells' => count($criticalAlerts),
                'warning_cells' => count($warningAlerts),
                'healthy_cells' => $healthyCount,
                'near_expiry_count' => $nearExpiryUnits->count(),
                'cleared_ready_intake' => $clearedDonations->count(),
            ],
        ];
    }

    /**
     * Save or update a facility's minimum safe stock threshold for a specific blood group and component.
     *
     * @param  array<string, mixed>  $payload
     */
    public function updateThreshold(int $facilityId, User $staff, array $payload): InventoryThreshold
    {
        return InventoryThreshold::updateOrCreate(
            [
                'facility_id' => $facilityId,
                'blood_type' => (string) $payload['blood_type'],
                'rhesus' => (string) $payload['rhesus'],
                'component_type' => (string) $payload['component_type'],
            ],
            [
                'minimum_safe_bags' => (int) $payload['minimum_safe_bags'],
                'warning_buffer_bags' => (int) $payload['warning_buffer_bags'],
                'updated_by' => $staff->id,
            ]
        );
    }

    /**
     * Atomically absorb a lab-cleared IMLTD blood donation bag into cold-chain blood_units inventory.
     *
     * @param  array<string, mixed>  $payload
     */
    public function intakeClearedDonation(int $bloodDonationId, User $staff, array $payload): BloodUnit
    {
        return DB::transaction(function () use ($bloodDonationId, $staff, $payload): BloodUnit {
            /** @var BloodDonation $donation */
            $donation = BloodDonation::query()
                ->whereKey($bloodDonationId)
                ->lockForUpdate()
                ->firstOrFail();

            $tempC = (float) $payload['storage_temperature_c'];
            $this->assertIntakeEligibility($donation, $staff, $tempC);

            /** @var BloodComponent $component */
            $component = $donation->component_type;
            $labRef = $this->resolveImltdLabRef($donation->id);
            $collectionDate = $donation->collected_at->copy()->startOfDay();
            $expiresAt = $collectionDate->copy()->addDays($component->shelfLifeDays());
            $notes = trim((string) ($payload['notes'] ?? ''));

            $unit = BloodUnit::create([
                'bag_barcode' => $donation->bag_barcode,
                'facility_id' => $donation->facility_id,
                'recorded_by' => $staff->id,
                'blood_donation_id' => $donation->id,
                'blood_type' => $donation->blood_type->value,
                'rhesus' => $donation->rhesus->value,
                'component_type' => $component->value,
                'volume_ml' => $donation->volume_ml,
                'collection_date' => $collectionDate->toDateString(),
                'expires_at' => $expiresAt->toDateString(),
                'storage_unit_code' => trim((string) $payload['storage_unit_code']),
                'storage_temperature_c' => $tempC,
                'imltd_lab_ref' => $labRef,
                'status' => BloodUnitStatus::AVAILABLE,
                'notes' => $notes !== ''
                    ? $notes
                    : "Diserap otomatis dari Lab IMLTD ({$labRef}) — Donasi {$donation->donation_code}.",
                'stored_at' => now(),
            ]);

            $donation->update([
                'status' => BloodDonationStatus::STORED_IN_INVENTORY,
            ]);

            $this->recordIntakeMutation($unit, $donation, $staff, $labRef, $tempC);

            return $unit;
        });
    }

    private function assertIntakeEligibility(BloodDonation $donation, User $staff, float $tempC): void
    {
        if ($staff->isUddStaff() && $staff->facility_id && $donation->facility_id !== $staff->facility_id) {
            abort(403, 'Anda hanya dapat menyerap kantong lolos IMLTD milik fasilitas UDD Anda.');
        }

        if ($donation->status !== BloodDonationStatus::IMLTD_CLEARED) {
            throw ValidationException::withMessages([
                'blood_donation_id' => "Kantong {$donation->bag_barcode} berstatus {$donation->status->label()} dan tidak memenuhi syarat serap inventori (wajib Lolos Uji IMLTD).",
            ]);
        }

        if (BloodUnit::where('blood_donation_id', $donation->id)->orWhere('bag_barcode', $donation->bag_barcode)->exists()) {
            throw ValidationException::withMessages([
                'blood_donation_id' => "Kantong {$donation->bag_barcode} sudah tercatat di dalam inventori kulkas.",
            ]);
        }

        /** @var BloodComponent $component */
        $component = $donation->component_type;
        if (! $component->isTemperatureWithinRange($tempC)) {
            throw ValidationException::withMessages([
                'storage_temperature_c' => sprintf(
                    'Suhu kulkas %.1f °C tidak sesuai standar rantai dingin %s (%s).',
                    $tempC,
                    $component->label(),
                    $component->storageTempLabel()
                ),
            ]);
        }
    }

    private function resolveImltdLabRef(int $donationId): string
    {
        if (! Schema::hasTable('imltd_screenings') || ! class_exists(ImltdScreening::class)) {
            return 'IMLTD-VERIFIED';
        }

        return (string) (ImltdScreening::where('blood_donation_id', $donationId)->value('lab_ref_code') ?? 'IMLTD-VERIFIED');
    }

    private function recordIntakeMutation(
        BloodUnit $unit,
        BloodDonation $donation,
        User $staff,
        string $labRef,
        float $tempC
    ): void {
        if (! Schema::hasTable('inventory_mutations') || ! class_exists(InventoryMutation::class)) {
            return;
        }

        InventoryMutation::create([
            'blood_unit_id' => $unit->id,
            'facility_id' => $unit->facility_id,
            'performed_by' => $staff->id,
            'mutation_type' => InventoryMutationType::STOCK_INTAKE,
            'previous_status' => BloodUnitStatus::AVAILABLE,
            'new_status' => BloodUnitStatus::AVAILABLE,
            'reference_code' => $labRef,
            'recipient_name' => $unit->storage_unit_code,
            'handover_temperature_c' => $tempC,
            'reason_notes' => "Penyerapan kantong lolos Lab IMLTD ({$donation->donation_code}) ke {$unit->storage_unit_code}.",
            'mutated_at' => now(),
        ]);
    }

    /**
     * @return array{min: int, warn: int}
     */
    public static function defaultThreshold(Rhesus $rhesus, BloodComponent $component): array
    {
        if ($rhesus === Rhesus::NEGATIVE) {
            return ['min' => 1, 'warn' => 2];
        }

        return match ($component) {
            BloodComponent::PRC => ['min' => 3, 'warn' => 5],
            BloodComponent::WB, BloodComponent::TC => ['min' => 2, 'warn' => 4],
            BloodComponent::FFP => ['min' => 1, 'warn' => 3],
        };
    }
}

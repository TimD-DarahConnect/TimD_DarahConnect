<?php

namespace App\Services\ClinicalDonation;

use App\Enums\DonorBookingStatus;
use App\Enums\DonorCommitmentStatus;
use App\Enums\PhysicalExaminationStatus;
use App\Enums\UserRole;
use App\Models\DonorBooking;
use App\Models\DonorCommitment;
use App\Models\Facility;
use App\Models\PhysicalExamination;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PhysicalExaminationWorkflowService
{
    public function __construct(
        private readonly PhysicalEligibilityService $eligibilityService
    ) {}

    public function resolveStaffFacility(User $staff): ?Facility
    {
        return $staff->facility_id
            ? Facility::find($staff->facility_id)
            : Facility::active()->udd()->orderBy('id')->first();
    }

    /**
     * @return array<string, mixed>
     */
    public function buildIndexViewData(User $staff, string $statusFilter, string $search): array
    {
        $facility = $this->resolveStaffFacility($staff);
        $facilityId = ($staff->isUddStaff() && $facility !== null) ? $facility->id : null;

        $examQuery = PhysicalExamination::query()
            ->with(['donor', 'examiner', 'facility', 'booking.session', 'commitment.bloodRequest'])
            ->latest('examined_at')
            ->latest('id')
            ->when($facilityId !== null, fn ($q) => $q->forFacility($facilityId))
            ->when($statusFilter === 'eligible', fn ($q) => $q->eligible())
            ->when($statusFilter === 'deferred', fn ($q) => $q->deferred())
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(fn ($sq) => $sq->where('exam_code', 'like', "%{$search}%")
                    ->orWhereHas('donor', fn ($dq) => $dq->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")));
            });

        $summaryBase = PhysicalExamination::query()->when($facilityId !== null, fn ($q) => $q->forFacility($facilityId));
        $total = (clone $summaryBase)->count();
        $eligible = (clone $summaryBase)->eligible()->count();

        return [
            'facility' => $facility,
            'examinations' => $examQuery->paginate(10)->withQueryString(),
            'readyBookings' => $this->loadReadyBookings($facilityId),
            'readyCommitments' => $this->loadReadyCommitments(),
            'statusFilter' => $statusFilter,
            'search' => $search,
            'summary' => [
                'total' => $total,
                'eligible' => $eligible,
                'deferred' => (clone $summaryBase)->deferred()->count(),
                'pass_rate' => $total > 0 ? round(($eligible / $total) * 100, 1) : 0.0,
            ],
        ];
    }

    /**
     * Lookup a booking or emergency commitment ticket for fast-track check-in.
     *
     * @return array{matched: bool, flash_type: string, message: string, params?: array<string, int>}
     */
    public function lookupFastTrackTicket(User $staff, string $rawCode): array
    {
        [$code, $token] = $this->parseLookupCode($rawCode);

        $booking = DonorBooking::query()
            ->with(['schedule', 'donor'])
            ->where(function ($q) use ($code, $token): void {
                $q->where('booking_code', $code)->orWhere('qr_token', $code);
                if ($token !== null && $token !== '') {
                    $q->orWhere('qr_token', $token);
                }
            })
            ->first();

        if ($booking !== null) {
            return $this->evaluateBookingLookup($staff, $booking);
        }

        $commitment = DonorCommitment::query()
            ->with(['donor', 'bloodRequest'])
            ->where('pledge_code', $code)
            ->orWhere('coordination_code', strtoupper($code))
            ->first();

        if ($commitment !== null) {
            return $commitment->isActiveCommitment()
                ? [
                    'matched' => true,
                    'flash_type' => 'success',
                    'message' => "Komitmen donor darurat {$commitment->pledge_code} atas nama {$commitment->donor?->name} ditemukan! Lanjutkan pemeriksaan fisik.",
                    'params' => ['commitment_id' => $commitment->id],
                ]
                : [
                    'matched' => false,
                    'flash_type' => 'warning',
                    'message' => "Komitmen {$commitment->pledge_code} sudah tidak aktif ({$commitment->status->label()}).",
                ];
        }

        return [
            'matched' => false,
            'flash_type' => 'error',
            'message' => 'Kode tiket booking atau komitmen tidak ditemukan. Periksa kembali kode atau pilih pendonor secara manual.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildCreateViewData(Request $request, User $staff): array
    {
        $facility = $this->resolveStaffFacility($staff);
        $prefill = $this->resolveCreatePrefill($request, $staff);

        return array_merge($prefill, [
            'facility' => $facility,
            'donors' => User::query()
                ->where('role', UserRole::PENDONOR->value)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'blood_type', 'rhesus', 'weight_kg', 'last_donated_at']),
            'thresholds' => $this->clinicalThresholds(),
        ]);
    }

    /**
     * Persist a physical examination record atomically alongside donor weight and booking/commitment check-in status.
     *
     * @param  array<string, mixed>  $validated
     */
    public function recordExamination(User $staff, Facility $facility, array $validated): PhysicalExamination
    {
        $donor = User::where('role', UserRole::PENDONOR->value)->findOrFail((int) $validated['donor_id']);
        $booking = ! empty($validated['donor_booking_id'])
            ? DonorBooking::with('schedule')->find((int) $validated['donor_booking_id'])
            : null;

        if ($booking !== null && $staff->isUddStaff() && $staff->facility_id && (int) $booking->schedule?->facility_id !== (int) $staff->facility_id) {
            abort(403, 'Tiket booking tersebut terdaftar pada fasilitas UDD lain.');
        }

        $commitment = ! empty($validated['donor_commitment_id'])
            ? DonorCommitment::find((int) $validated['donor_commitment_id'])
            : null;

        $evaluation = $this->eligibilityService->evaluate($validated, $donor, $validated['override_deferral_type'] ?? null);

        return DB::transaction(function () use ($facility, $staff, $donor, $booking, $commitment, $validated, $evaluation): PhysicalExamination {
            $exam = PhysicalExamination::create([
                'facility_id' => $facility->id,
                'examiner_id' => $staff->id,
                'donor_id' => $donor->id,
                'donor_booking_id' => $booking?->id,
                'donor_commitment_id' => $commitment?->id,
                'checkin_channel' => $validated['checkin_channel'],
                'systolic_bp' => (int) $validated['systolic_bp'],
                'diastolic_bp' => (int) $validated['diastolic_bp'],
                'hemoglobin_level' => round((float) $validated['hemoglobin_level'], 1),
                'weight_kg' => round((float) $validated['weight_kg'], 1),
                'body_temperature_c' => round((float) $validated['body_temperature_c'], 1),
                'pulse_bpm' => (int) $validated['pulse_bpm'],
                'arm_skin_healthy' => (bool) $validated['arm_skin_healthy'],
                'eligibility_status' => $evaluation['eligibility_status']->value,
                'recommended_bag_volume_ml' => $evaluation['recommended_bag_volume_ml'],
                'deferral_reasons' => $evaluation['deferral_reasons'],
                'deferred_until' => $evaluation['deferred_until']?->toDateString(),
                'clinical_notes' => $validated['clinical_notes'] ?? null,
                'examined_at' => now(),
            ]);

            $donor->update(['weight_kg' => (int) round((float) $validated['weight_kg'])]);
            $this->markUpstreamArrival($booking, $commitment);

            return $exam;
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function evaluateStoredExamination(PhysicalExamination $examination): array
    {
        $manualOverride = $examination->eligibility_status === PhysicalExaminationStatus::DEFERRED_PERMANENT
            ? PhysicalExaminationStatus::DEFERRED_PERMANENT->value
            : null;

        $evaluation = $this->eligibilityService->evaluate([
            'systolic_bp' => $examination->systolic_bp,
            'diastolic_bp' => $examination->diastolic_bp,
            'hemoglobin_level' => $examination->hemoglobin_level,
            'weight_kg' => $examination->weight_kg,
            'body_temperature_c' => $examination->body_temperature_c,
            'pulse_bpm' => $examination->pulse_bpm,
            'arm_skin_healthy' => $examination->arm_skin_healthy,
        ], $examination->donor, $manualOverride);

        return $evaluation['vital_checks'];
    }

    private function loadReadyBookings(?int $facilityId)
    {
        return DonorBooking::query()
            ->with(['donor', 'schedule.facility', 'session'])
            ->whereIn('status', [DonorBookingStatus::CONFIRMED->value, DonorBookingStatus::CHECKED_IN->value])
            ->when($facilityId !== null, fn ($q) => $q->whereHas('schedule', fn ($sq) => $sq->where('facility_id', $facilityId)))
            ->whereDoesntHave('donor', fn ($q) => $q->where('is_active', false))
            ->orderByDesc('confirmed_at')
            ->limit(8)
            ->get();
    }

    private function loadReadyCommitments()
    {
        return DonorCommitment::query()
            ->with(['donor', 'bloodRequest.facility'])
            ->whereIn('status', [DonorCommitmentStatus::COMMITTED->value, DonorCommitmentStatus::ARRIVED->value])
            ->orderBy('estimated_arrival_at')
            ->limit(6)
            ->get();
    }

    /**
     * @return array{0: string, 1: string|null}
     */
    private function parseLookupCode(string $raw): array
    {
        $trimmed = trim($raw);
        if (! str_starts_with($trimmed, '{')) {
            return [$trimmed, null];
        }

        $decoded = json_decode($trimmed, true);
        if (! is_array($decoded)) {
            return [$trimmed, null];
        }

        return [
            trim((string) ($decoded['code'] ?? $trimmed)),
            isset($decoded['token']) ? trim((string) $decoded['token']) : null,
        ];
    }

    /**
     * @return array{matched: bool, flash_type: string, message: string, params?: array<string, int>}
     */
    private function evaluateBookingLookup(User $staff, DonorBooking $booking): array
    {
        if ($staff->isUddStaff() && $staff->facility_id && (int) $booking->schedule?->facility_id !== (int) $staff->facility_id) {
            return [
                'matched' => false,
                'flash_type' => 'error',
                'message' => "Tiket {$booking->booking_code} terdaftar pada fasilitas UDD lain dan tidak berada dalam lokasi layanan Anda.",
            ];
        }

        if (! in_array($booking->status, [DonorBookingStatus::CONFIRMED, DonorBookingStatus::CHECKED_IN], true)) {
            return [
                'matched' => false,
                'flash_type' => 'warning',
                'message' => "Tiket {$booking->booking_code} berstatus \"{$booking->status->label()}\" sehingga belum/tidak dapat diperiksa di loket fisik.",
            ];
        }

        return [
            'matched' => true,
            'flash_type' => 'success',
            'message' => "Tiket {$booking->booking_code} atas nama {$booking->donor?->name} terverifikasi! Lanjutkan pencatatan vital pra-donor.",
            'params' => ['booking_id' => $booking->id],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveCreatePrefill(Request $request, User $staff): array
    {
        $state = [
            'selectedBooking' => null,
            'selectedCommitment' => null,
            'selectedDonor' => null,
            'channel' => PhysicalExamination::CHANNEL_WALK_IN,
        ];

        if ($request->filled('booking_id')) {
            $booking = DonorBooking::with(['donor.region', 'schedule.facility', 'session', 'screening'])->find((int) $request->query('booking_id'));
            $sameFacility = ! $staff->isUddStaff() || ! $staff->facility_id || (int) $booking?->schedule?->facility_id === (int) $staff->facility_id;

            if ($booking && $sameFacility && in_array($booking->status, [DonorBookingStatus::CONFIRMED, DonorBookingStatus::CHECKED_IN], true)) {
                $state['selectedBooking'] = $booking;
                $state['selectedDonor'] = $booking->donor;
                $state['channel'] = PhysicalExamination::CHANNEL_BOOKING_QR;
            }

            return $state;
        }

        if ($request->filled('commitment_id')) {
            $commitment = DonorCommitment::with(['donor.region', 'bloodRequest.facility'])->find((int) $request->query('commitment_id'));
            if ($commitment && $commitment->isActiveCommitment()) {
                $state['selectedCommitment'] = $commitment;
                $state['selectedDonor'] = $commitment->donor;
                $state['channel'] = PhysicalExamination::CHANNEL_EMERGENCY_PLEDGE;
            }

            return $state;
        }

        if ($request->filled('donor_id')) {
            $state['selectedDonor'] = User::where('role', UserRole::PENDONOR->value)->find((int) $request->query('donor_id'));
        }

        return $state;
    }

    private function markUpstreamArrival(?DonorBooking $booking, ?DonorCommitment $commitment): void
    {
        if ($booking !== null && $booking->status === DonorBookingStatus::CONFIRMED) {
            $booking->update(['status' => DonorBookingStatus::CHECKED_IN->value, 'checked_in_at' => now()]);
        }

        if ($commitment !== null && $commitment->status === DonorCommitmentStatus::COMMITTED) {
            $commitment->update(['status' => DonorCommitmentStatus::ARRIVED->value, 'arrived_at' => now()]);
        }
    }

    /**
     * @return array<string, int|float>
     */
    private function clinicalThresholds(): array
    {
        return [
            'systolic_min' => PhysicalEligibilityService::SYSTOLIC_MIN,
            'systolic_max' => PhysicalEligibilityService::SYSTOLIC_MAX,
            'diastolic_min' => PhysicalEligibilityService::DIASTOLIC_MIN,
            'diastolic_max' => PhysicalEligibilityService::DIASTOLIC_MAX,
            'hb_min' => PhysicalEligibilityService::HB_MIN,
            'hb_max' => PhysicalEligibilityService::HB_MAX,
            'weight_min_350' => PhysicalEligibilityService::WEIGHT_MIN_350ML,
            'weight_min_450' => PhysicalEligibilityService::WEIGHT_MIN_450ML,
            'temp_min' => PhysicalEligibilityService::TEMP_MIN,
            'temp_max' => PhysicalEligibilityService::TEMP_MAX,
            'pulse_min' => PhysicalEligibilityService::PULSE_MIN,
            'pulse_max' => PhysicalEligibilityService::PULSE_MAX,
        ];
    }
}

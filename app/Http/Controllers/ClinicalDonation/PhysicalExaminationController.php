<?php

namespace App\Http\Controllers\ClinicalDonation;

use App\Enums\DonorBookingStatus;
use App\Enums\DonorCommitmentStatus;
use App\Enums\PhysicalExaminationStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\ClinicalDonation\StorePhysicalExaminationRequest;
use App\Models\DonorBooking;
use App\Models\DonorCommitment;
use App\Models\Facility;
use App\Models\PhysicalExamination;
use App\Models\User;
use App\Services\ClinicalDonation\PhysicalEligibilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PhysicalExaminationController extends Controller
{
    public function __construct(
        private readonly PhysicalEligibilityService $eligibilityService
    ) {}

    /**
     * Display UDD pre-donor physical examination queue, fast-track QR lookup, and examination log.
     */
    public function index(Request $request): View
    {
        $staff = $request->user();
        $facility = $this->resolveStaffFacility($staff);
        $statusFilter = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('q', ''));

        $examQuery = PhysicalExamination::query()
            ->with(['donor', 'examiner', 'facility', 'booking.session', 'commitment.bloodRequest'])
            ->latest('examined_at')
            ->latest('id');

        if ($staff->isUddStaff() && $facility !== null) {
            $examQuery->forFacility($facility->id);
        }

        if ($statusFilter === 'eligible') {
            $examQuery->eligible();
        } elseif ($statusFilter === 'deferred') {
            $examQuery->deferred();
        }

        if ($search !== '') {
            $examQuery->where(function ($q) use ($search): void {
                $q->where('exam_code', 'like', "%{$search}%")
                    ->orWhereHas('donor', fn ($dq) => $dq->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            });
        }

        $examinations = $examQuery->paginate(10)->withQueryString();

        $summaryBase = PhysicalExamination::query();
        if ($staff->isUddStaff() && $facility !== null) {
            $summaryBase->forFacility($facility->id);
        }

        $totalExamined = (clone $summaryBase)->count();
        $eligibleCount = (clone $summaryBase)->eligible()->count();
        $deferredCount = (clone $summaryBase)->deferred()->count();

        // Confirmed bookings ready for on-site physical check-in
        $readyBookings = DonorBooking::query()
            ->with(['donor', 'schedule.facility', 'session'])
            ->whereIn('status', [
                DonorBookingStatus::CONFIRMED->value,
                DonorBookingStatus::CHECKED_IN->value,
            ])
            ->when($staff->isUddStaff() && $facility !== null, function ($q) use ($facility): void {
                $q->whereHas('schedule', fn ($sq) => $sq->where('facility_id', $facility->id));
            })
            ->whereDoesntHave('donor', fn ($q) => $q->where('is_active', false))
            ->orderByDesc('confirmed_at')
            ->limit(8)
            ->get();

        // Active emergency donor pledges ready for on-site examination
        $readyCommitments = DonorCommitment::query()
            ->with(['donor', 'bloodRequest.facility'])
            ->whereIn('status', [
                DonorCommitmentStatus::COMMITTED->value,
                DonorCommitmentStatus::ARRIVED->value,
            ])
            ->orderBy('estimated_arrival_at')
            ->limit(6)
            ->get();

        return view('clinical-donations.examinations.index', [
            'facility' => $facility,
            'examinations' => $examinations,
            'readyBookings' => $readyBookings,
            'readyCommitments' => $readyCommitments,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'summary' => [
                'total' => $totalExamined,
                'eligible' => $eligibleCount,
                'deferred' => $deferredCount,
                'pass_rate' => $totalExamined > 0 ? round(($eligibleCount / $totalExamined) * 100, 1) : 0.0,
            ],
        ]);
    }

    /**
     * Fast-track check-in lookup using QR JSON payload, booking code (DC-BKG-...), or pledge code (DC-PLG-...).
     */
    public function lookup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'lookup_code' => ['required', 'string', 'max:500'],
        ], [
            'lookup_code.required' => 'Masukkan kode tiket booking, kode komitmen, atau hasil pindai QR Code terlebih dahulu.',
        ]);

        $raw = trim((string) $validated['lookup_code']);
        $code = $raw;
        $token = null;

        if (str_starts_with($raw, '{')) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $code = trim((string) ($decoded['code'] ?? $raw));
                $token = isset($decoded['token']) ? trim((string) $decoded['token']) : null;
            }
        }

        // 1. Check DonorBooking by booking_code or qr_token
        $booking = DonorBooking::query()
            ->with(['schedule', 'donor'])
            ->where(function ($q) use ($code, $token): void {
                $q->where('booking_code', $code)
                    ->orWhere('qr_token', $code);
                if ($token !== null && $token !== '') {
                    $q->orWhere('qr_token', $token);
                }
            })
            ->first();

        if ($booking !== null) {
            $staff = $request->user();
            if ($staff->isUddStaff() && $staff->facility_id && (int) $booking->schedule?->facility_id !== (int) $staff->facility_id) {
                return back()->with('error', "Tiket {$booking->booking_code} terdaftar pada fasilitas UDD lain dan tidak berada dalam lokasi layanan Anda.");
            }

            if (! in_array($booking->status, [DonorBookingStatus::CONFIRMED, DonorBookingStatus::CHECKED_IN], true)) {
                return back()->with('warning', "Tiket {$booking->booking_code} berstatus \"{$booking->status->label()}\" sehingga belum/tidak dapat diperiksa di loket fisik.");
            }

            return redirect()
                ->route('clinical.examinations.create', ['booking_id' => $booking->id])
                ->with('success', "Tiket {$booking->booking_code} atas nama {$booking->donor?->name} terverifikasi! Lanjutkan pencatatan vital pra-donor.");
        }

        // 2. Check DonorCommitment by pledge_code or coordination_code
        $commitment = DonorCommitment::query()
            ->with(['donor', 'bloodRequest'])
            ->where('pledge_code', $code)
            ->orWhere('coordination_code', strtoupper($code))
            ->first();

        if ($commitment !== null) {
            if (! $commitment->isActiveCommitment()) {
                return back()->with('warning', "Komitmen {$commitment->pledge_code} sudah tidak aktif ({$commitment->status->label()}).");
            }

            return redirect()
                ->route('clinical.examinations.create', ['commitment_id' => $commitment->id])
                ->with('success', "Komitmen donor darurat {$commitment->pledge_code} atas nama {$commitment->donor?->name} ditemukan! Lanjutkan pemeriksaan fisik.");
        }

        return back()
            ->withInput()
            ->with('error', 'Kode tiket booking atau komitmen tidak ditemukan. Periksa kembali kode atau pilih pendonor secara manual.');
    }

    /**
     * Show the pre-donor physical examination form (supports prefill from booking, commitment, or walk-in).
     */
    public function create(Request $request): View
    {
        $staff = $request->user();
        $facility = $this->resolveStaffFacility($staff);

        $selectedBooking = null;
        $selectedCommitment = null;
        $selectedDonor = null;
        $channel = PhysicalExamination::CHANNEL_WALK_IN;

        if ($request->filled('booking_id')) {
            $booking = DonorBooking::with(['donor.region', 'schedule.facility', 'session', 'screening'])
                ->find((int) $request->query('booking_id'));

            if ($booking && in_array($booking->status, [DonorBookingStatus::CONFIRMED, DonorBookingStatus::CHECKED_IN], true)) {
                if (! $staff->isUddStaff() || ! $staff->facility_id || (int) $booking->schedule?->facility_id === (int) $staff->facility_id) {
                    $selectedBooking = $booking;
                    $selectedDonor = $booking->donor;
                    $channel = PhysicalExamination::CHANNEL_BOOKING_QR;
                }
            }
        } elseif ($request->filled('commitment_id')) {
            $commitment = DonorCommitment::with(['donor.region', 'bloodRequest.facility'])
                ->find((int) $request->query('commitment_id'));

            if ($commitment && $commitment->isActiveCommitment()) {
                $selectedCommitment = $commitment;
                $selectedDonor = $commitment->donor;
                $channel = PhysicalExamination::CHANNEL_EMERGENCY_PLEDGE;
            }
        } elseif ($request->filled('donor_id')) {
            $donor = User::where('role', UserRole::PENDONOR->value)->find((int) $request->query('donor_id'));
            if ($donor) {
                $selectedDonor = $donor;
            }
        }

        $donors = User::query()
            ->where('role', UserRole::PENDONOR->value)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'blood_type', 'rhesus', 'weight_kg', 'last_donated_at']);

        return view('clinical-donations.examinations.create', [
            'facility' => $facility,
            'selectedBooking' => $selectedBooking,
            'selectedCommitment' => $selectedCommitment,
            'selectedDonor' => $selectedDonor,
            'channel' => $channel,
            'donors' => $donors,
            'thresholds' => [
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
            ],
        ]);
    }

    /**
     * Evaluate and store a pre-donor physical examination record atomically.
     */
    public function store(StorePhysicalExaminationRequest $request): RedirectResponse
    {
        $staff = $request->user();
        $facility = $this->resolveStaffFacility($staff);

        if ($facility === null) {
            return back()->with('error', 'Akun petugas belum terhubung ke fasilitas UDD aktif.');
        }

        $validated = $request->validated();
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

        $evaluation = $this->eligibilityService->evaluate(
            $validated,
            $donor,
            $validated['override_deferral_type'] ?? null
        );

        /** @var PhysicalExamination $examination */
        $examination = DB::transaction(function () use ($facility, $staff, $donor, $booking, $commitment, $validated, $evaluation): PhysicalExamination {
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

            // Update latest measured donor weight
            $donor->update([
                'weight_kg' => (int) round((float) $validated['weight_kg']),
            ]);

            // Mark linked booking as checked-in on-site
            if ($booking !== null && $booking->status === DonorBookingStatus::CONFIRMED) {
                $booking->update([
                    'status' => DonorBookingStatus::CHECKED_IN->value,
                    'checked_in_at' => now(),
                ]);
            }

            // Mark linked emergency commitment as arrived on-site
            if ($commitment !== null && $commitment->status === DonorCommitmentStatus::COMMITTED) {
                $commitment->update([
                    'status' => DonorCommitmentStatus::ARRIVED->value,
                    'arrived_at' => now(),
                ]);
            }

            return $exam;
        });

        $flashType = $examination->isEligible() ? 'success' : 'warning';
        $flashMessage = $examination->isEligible()
            ? "Pemeriksaan fisik ({$examination->exam_code}) LOLOS! {$donor->name} layak melanjutkan tindakan flebotomi (rekomendasi kantong {$examination->recommended_bag_volume_ml} ml)."
            : "Pemeriksaan fisik ({$examination->exam_code}) tercatat berstatus {$examination->eligibility_status->label()}. Pendonor belum dapat dilanjutkan ke kursi flebotomi.";

        return redirect()
            ->route('clinical.examinations.show', $examination)
            ->with($flashType, $flashMessage);
    }

    /**
     * Display detailed physical examination outcome and per-parameter medical evaluation.
     */
    public function show(Request $request, PhysicalExamination $examination): View
    {
        $staff = $request->user();
        if ($staff->isUddStaff() && $staff->facility_id && (int) $examination->facility_id !== (int) $staff->facility_id) {
            abort(403, 'Anda tidak berwenang melihat rekam pemeriksaan fisik milik fasilitas UDD lain.');
        }

        $examination->load([
            'facility.region',
            'examiner',
            'donor.region',
            'booking.schedule',
            'booking.session',
            'commitment.bloodRequest.facility',
        ]);

        $evaluation = $this->eligibilityService->evaluate([
            'systolic_bp' => $examination->systolic_bp,
            'diastolic_bp' => $examination->diastolic_bp,
            'hemoglobin_level' => $examination->hemoglobin_level,
            'weight_kg' => $examination->weight_kg,
            'body_temperature_c' => $examination->body_temperature_c,
            'pulse_bpm' => $examination->pulse_bpm,
            'arm_skin_healthy' => $examination->arm_skin_healthy,
        ], $examination->donor, $examination->eligibility_status === PhysicalExaminationStatus::DEFERRED_PERMANENT ? PhysicalExaminationStatus::DEFERRED_PERMANENT->value : null);

        return view('clinical-donations.examinations.show', [
            'examination' => $examination,
            'vitalChecks' => $evaluation['vital_checks'],
        ]);
    }

    private function resolveStaffFacility(User $staff): ?Facility
    {
        if ($staff->facility_id) {
            return Facility::find($staff->facility_id);
        }

        return Facility::active()->udd()->orderBy('id')->first();
    }
}

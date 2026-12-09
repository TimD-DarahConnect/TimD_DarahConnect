<?php

namespace App\Http\Controllers\TransfusionHandover;

use App\Enums\BloodRequestStatus;
use App\Enums\BloodUnitStatus;
use App\Enums\CrossmatchResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\TransfusionHandover\StoreCrossmatchTestRequest;
use App\Models\BloodRequest;
use App\Models\BloodUnit;
use App\Models\CrossmatchTest;
use App\Models\Facility;
use App\Models\User;
use App\Services\TransfusionHandover\CrossmatchEvaluationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CrossmatchController extends Controller
{
    public function __construct(
        private readonly CrossmatchEvaluationService $evaluationService
    ) {}

    /**
     * Display BDRS/UDD crossmatch queue (active patient requests) and serological test records.
     */
    public function index(Request $request): View
    {
        $staff = $request->user();
        $facility = $this->resolveStaffFacility($staff);

        $resultFilter = (string) $request->query('result', 'all');
        $search = trim((string) $request->query('q', ''));

        $testsQuery = CrossmatchTest::query()
            ->with(['bloodRequest.facility', 'bloodUnit', 'facility', 'tester'])
            ->latest('tested_at')
            ->latest('id');

        if ($resultFilter === 'compatible') {
            $testsQuery->compatible();
        } elseif ($resultFilter === 'incompatible') {
            $testsQuery->incompatible();
        }

        if ($search !== '') {
            $testsQuery->where(function ($q) use ($search): void {
                $q->where('crossmatch_code', 'like', "%{$search}%")
                    ->orWhere('patient_sample_code', 'like', "%{$search}%")
                    ->orWhereHas('bloodRequest', fn ($rq) => $rq->where('request_code', 'like', "%{$search}%")->orWhere('patient_name', 'like', "%{$search}%"))
                    ->orWhereHas('bloodUnit', fn ($uq) => $uq->where('bag_barcode', 'like', "%{$search}%"));
            });
        }

        $crossmatches = $testsQuery->paginate(10)->withQueryString();

        $activeRequests = BloodRequest::query()
            ->with(['facility'])
            ->active()
            ->whereColumn('bags_fulfilled', '<', 'bags_needed')
            ->orderByUrgency()
            ->limit(8)
            ->get();

        $summary = [
            'total' => CrossmatchTest::count(),
            'compatible' => CrossmatchTest::compatible()->count(),
            'incompatible' => CrossmatchTest::incompatible()->count(),
            'active_requests' => BloodRequest::active()->whereColumn('bags_fulfilled', '<', 'bags_needed')->count(),
        ];

        return view('transfusion-handovers.crossmatches.index', [
            'facility' => $facility,
            'crossmatches' => $crossmatches,
            'activeRequests' => $activeRequests,
            'resultFilter' => $resultFilter,
            'search' => $search,
            'summary' => $summary,
        ]);
    }

    /**
     * Show the crossmatch laboratory test recording form.
     */
    public function create(Request $request): View
    {
        $staff = $request->user();
        $facility = $this->resolveStaffFacility($staff);

        $activeRequests = BloodRequest::query()
            ->with(['facility'])
            ->active()
            ->whereColumn('bags_fulfilled', '<', 'bags_needed')
            ->orderByUrgency()
            ->get();

        $availableUnits = BloodUnit::query()
            ->with(['facility'])
            ->available()
            ->orderByFefo()
            ->get();

        $selectedRequestId = (int) $request->query('blood_request_id', old('blood_request_id', $activeRequests->first()?->id ?? 0));

        return view('transfusion-handovers.crossmatches.create', [
            'facility' => $facility,
            'activeRequests' => $activeRequests,
            'availableUnits' => $availableUnits,
            'selectedRequestId' => $selectedRequestId,
            'agglutinationOptions' => [
                'negative' => 'Negatif (Tidak Ada Aglutinasi)',
                '1+' => 'Positif 1+ (Aglutinasi Lemah)',
                '2+' => 'Positif 2+ (Aglutinasi Sedang)',
                '3+' => 'Positif 3+ (Aglutinasi Kuat)',
                '4+' => 'Positif 4+ (Aglutinasi Masif)',
                'hemolysis' => 'Hemolisis (Lisis Sel Darah)',
            ],
        ]);
    }

    /**
     * Atomically evaluate and store a crossmatch test, reserving the blood unit when compatible.
     */
    public function store(StoreCrossmatchTestRequest $request): RedirectResponse
    {
        $staff = $request->user();
        $facility = $this->resolveStaffFacility($staff);

        if ($facility === null) {
            return back()->with('error', 'Akun petugas belum terhubung ke fasilitas RS atau UDD aktif.');
        }

        $validated = $request->validated();

        $outcome = DB::transaction(function () use ($facility, $staff, $validated): array {
            /** @var BloodRequest $bloodRequest */
            $bloodRequest = BloodRequest::query()
                ->whereKey((int) $validated['blood_request_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($bloodRequest->status !== BloodRequestStatus::ACTIVE) {
                return ['error' => "Permohonan {$bloodRequest->request_code} tidak berstatus aktif sehingga tidak dapat dilakukan uji silang serasi."];
            }

            /** @var BloodUnit $bloodUnit */
            $bloodUnit = BloodUnit::query()
                ->whereKey((int) $validated['blood_unit_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (! $bloodUnit->isAvailable()) {
                return ['error' => "Kantong {$bloodUnit->bag_barcode} sudah tidak berstatus tersedia ({$bloodUnit->status->label()}) atau telah kedaluwarsa."];
            }

            $evaluation = $this->evaluationService->evaluate($bloodRequest, $bloodUnit, [
                'major_phase' => $validated['major_phase'],
                'minor_phase' => $validated['minor_phase'],
                'auto_control' => $validated['auto_control'],
                'direct_coombs' => $validated['direct_coombs'],
            ]);

            $crossmatch = CrossmatchTest::create([
                'blood_request_id' => $bloodRequest->id,
                'blood_unit_id' => $bloodUnit->id,
                'facility_id' => $facility->id,
                'tested_by' => $staff->id,
                'patient_sample_code' => $validated['patient_sample_code'],
                'test_method' => $validated['test_method'],
                'abo_rh_compatible' => $evaluation['abo_rh_compatible'],
                'major_phase' => $validated['major_phase'],
                'minor_phase' => $validated['minor_phase'],
                'auto_control' => $validated['auto_control'],
                'direct_coombs' => $validated['direct_coombs'],
                'result' => $evaluation['result']->value,
                'evaluation_reasons' => $evaluation['reasons'],
                'lab_notes' => $validated['lab_notes'] ?? null,
                'tested_at' => now(),
            ]);

            // Reserve compatible blood unit immediately to prevent double-dispensing before BAST
            if ($evaluation['result'] === CrossmatchResult::COMPATIBLE) {
                $bloodUnit->update([
                    'status' => BloodUnitStatus::RESERVED->value,
                ]);
            }

            return ['crossmatch' => $crossmatch, 'blood_unit' => $bloodUnit, 'blood_request' => $bloodRequest];
        });

        if (isset($outcome['error'])) {
            return back()
                ->withInput()
                ->with('error', $outcome['error']);
        }

        /** @var CrossmatchTest $crossmatch */
        $crossmatch = $outcome['crossmatch'];
        /** @var BloodUnit $bloodUnit */
        $bloodUnit = $outcome['blood_unit'];
        /** @var BloodRequest $bloodRequest */
        $bloodRequest = $outcome['blood_request'];

        if ($crossmatch->isCompatible()) {
            return redirect()
                ->route('handovers.crossmatches.show', $crossmatch)
                ->with(
                    'success',
                    "Uji silang serasi ({$crossmatch->crossmatch_code}) KOMPATIBEL! Kantong {$bloodUnit->bag_barcode} telah direservasi untuk pasien {$bloodRequest->patient_name} dan siap dilanjutkan ke penerbitan BAST."
                );
        }

        return redirect()
            ->route('handovers.crossmatches.show', $crossmatch)
            ->with(
                'warning',
                "Hasil uji silang serasi ({$crossmatch->crossmatch_code}): {$crossmatch->result->label()}. Kantong {$bloodUnit->bag_barcode} TIDAK diizinkan untuk transfusi pasien ini dan tetap berstatus tersedia bagi pasien kompatibel lain."
            );
    }

    /**
     * Display detailed serological crossmatch report and BAST handover readiness.
     */
    public function show(CrossmatchTest $crossmatch): View
    {
        $crossmatch->load([
            'bloodRequest.facility',
            'bloodRequest.requester',
            'bloodUnit.facility',
            'facility.region',
            'tester',
        ]);

        return view('transfusion-handovers.crossmatches.show', [
            'crossmatch' => $crossmatch,
        ]);
    }

    private function resolveStaffFacility(User $staff): ?Facility
    {
        if ($staff->facility_id) {
            return Facility::find($staff->facility_id);
        }

        return Facility::active()->hospitals()->orderBy('id')->first()
            ?? Facility::active()->orderBy('id')->first();
    }
}

<?php

namespace App\Http\Controllers\InterFacilityTransfer;

use App\Http\Controllers\Controller;
use App\Http\Requests\InterFacilityTransfer\DispatchTransferRequest;
use App\Http\Requests\InterFacilityTransfer\RejectTransferRequest;
use App\Models\BloodTransferRequest;
use App\Models\User;
use App\Services\InterFacilityTransfer\TransferDispatchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransferDispatchController extends Controller
{
    public function __construct(
        private readonly TransferDispatchService $dispatchService
    ) {}

    /**
     * Display the UDD stock validation, authorization, and coolbox dispatch form for a submitted SPD.
     */
    public function create(Request $request, BloodTransferRequest $transfer): View|RedirectResponse
    {
        $this->authorizeTargetUdd($request->user(), $transfer);

        if (! $transfer->canBeDispatchedByUdd()) {
            return redirect()
                ->route('transfers.show', $transfer)
                ->with('warning', "Dokumen {$transfer->spd_number} sudah berstatus {$transfer->status->label()} dan tidak lagi menunggu otorisasi UDD.");
        }

        $transfer->load(['requestingFacility', 'targetUddFacility', 'requester', 'items']);
        $stockAssessment = $this->dispatchService->assessStockAvailability($transfer);

        // Compute suggested safe departure temperature from the first requested component
        $firstItem = $transfer->items->first();
        $suggestedTemp = $firstItem
            ? round(($firstItem->component_type->storageTempMin() + $firstItem->component_type->storageTempMax()) / 2, 1)
            : 4.0;

        return view('inter-facility-transfers.dispatch', [
            'transfer' => $transfer,
            'stockAssessment' => $stockAssessment,
            'suggestedSealNumber' => $this->dispatchService->generateSuggestedSealNumber(),
            'suggestedTemp' => $suggestedTemp,
        ]);
    }

    /**
     * Authorize FEFO stock allocation, record coolbox seal & departure temperature, and dispatch SPD.
     */
    public function store(DispatchTransferRequest $request, BloodTransferRequest $transfer): RedirectResponse
    {
        $this->authorizeTargetUdd($request->user(), $transfer);

        $dispatched = $this->dispatchService->dispatchTransfer(
            $transfer,
            $request->user(),
            $request->validated()
        );

        return redirect()
            ->route('transfers.show', $dispatched)
            ->with(
                'success',
                "Otorisasi & pengiriman {$dispatched->spd_number} selesai dicatat. {$dispatched->total_bags_approved} kantong dikeluarkan secara FEFO dengan segel coolbox {$dispatched->coolbox_seal_number} (suhu berangkat ".number_format((float) $dispatched->departure_temperature_c, 1).' °C).'
            );
    }

    /**
     * Officially reject a submitted SPD when target UDD stock cannot fulfill the transfer.
     */
    public function reject(RejectTransferRequest $request, BloodTransferRequest $transfer): RedirectResponse
    {
        $this->authorizeTargetUdd($request->user(), $transfer);

        $rejected = $this->dispatchService->rejectTransfer(
            $transfer,
            $request->user(),
            (string) $request->validated('authorization_notes')
        );

        return redirect()
            ->route('transfers.show', $rejected)
            ->with('warning', "SPD {$rejected->spd_number} resmi ditolak oleh logistik UDD dengan keterangan tercatat.");
    }

    private function authorizeTargetUdd(User $user, BloodTransferRequest $transfer): void
    {
        if ($user->isAdmin()) {
            return;
        }

        if ($user->isUddStaff() && $user->facility_id && (int) $transfer->target_udd_facility_id === (int) $user->facility_id) {
            return;
        }

        abort(403, 'Anda hanya dapat mengotorisasi SPD yang ditujukan ke fasilitas UDD Anda.');
    }
}

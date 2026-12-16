<?php

namespace App\Http\Controllers\InterFacilityTransfer;

use App\Http\Controllers\Controller;
use App\Http\Requests\InterFacilityTransfer\ReceiveTransferRequest;
use App\Models\BloodTransferRequest;
use App\Models\User;
use App\Services\InterFacilityTransfer\TransferReceiptService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransferReceiptController extends Controller
{
    public function __construct(
        private readonly TransferReceiptService $receiptService
    ) {}

    /**
     * Show the BDRS physical arrival verification & digital receipt form for an in-transit SPD.
     */
    public function create(Request $request, BloodTransferRequest $transfer): View|RedirectResponse
    {
        $this->authorizeRequestingBdrs($request->user(), $transfer);

        if (! $transfer->canBeReceivedByBdrs()) {
            return redirect()
                ->route('transfers.show', $transfer)
                ->with('warning', "Dokumen {$transfer->spd_number} berstatus {$transfer->status->label()} dan tidak sedang dalam pengiriman coolbox.");
        }

        $transfer->load(['requestingFacility', 'targetUddFacility', 'requester', 'authorizer', 'items']);

        return view('inter-facility-transfers.receive', [
            'transfer' => $transfer,
        ]);
    }

    /**
     * Persist BDRS arrival inspection, cold-chain excursion evaluation, and digital receipt confirmation.
     */
    public function store(ReceiveTransferRequest $request, BloodTransferRequest $transfer): RedirectResponse
    {
        $this->authorizeRequestingBdrs($request->user(), $transfer);

        $received = $this->receiptService->confirmArrivalReceipt(
            $transfer,
            $request->user(),
            $request->validated()
        );

        if ($received->cold_chain_excursion) {
            return redirect()
                ->route('transfers.show', $received)
                ->with(
                    'warning',
                    "Tanda terima digital {$received->spd_number} tersimpan dengan PERINGATAN DEVIASI RANTAI DINGIN (Cold-Chain Excursion). Suhu tiba: ".number_format((float) $received->arrival_temperature_c, 1).' °C.'
                );
        }

        return redirect()
            ->route('transfers.show', $received)
            ->with(
                'success',
                "Tanda terima digital {$received->spd_number} berhasil diterbitkan. {$received->total_bags_received} kantong diterima layak pada suhu ".number_format((float) $received->arrival_temperature_c, 1).' °C dengan segel utuh.'
            );
    }

    private function authorizeRequestingBdrs(User $user, BloodTransferRequest $transfer): void
    {
        if ($user->isAdmin()) {
            return;
        }

        if ($user->isHospitalStaff() && $user->facility_id && (int) $transfer->requesting_facility_id === (int) $user->facility_id) {
            return;
        }

        abort(403, 'Anda hanya dapat memverifikasi kedatangan SPD yang diajukan oleh BDRS rumah sakit Anda.');
    }
}

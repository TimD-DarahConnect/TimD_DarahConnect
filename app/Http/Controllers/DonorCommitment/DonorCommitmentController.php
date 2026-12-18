<?php

namespace App\Http\Controllers\DonorCommitment;

use App\Http\Controllers\Controller;
use App\Http\Requests\DonorCommitment\CancelDonorCommitmentRequest;
use App\Http\Requests\DonorCommitment\StoreDonorCommitmentRequest;
use App\Models\BloodRequest;
use App\Models\DonorCommitment;
use App\Services\DonorCommitment\DonorCommitmentWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DonorCommitmentController extends Controller
{
    public function __construct(
        private readonly DonorCommitmentWorkflowService $workflow
    ) {}

    public function index(Request $request): View
    {
        return view('donor-commitments.index', $this->workflow->buildIndexData($request->user()));
    }

    public function create(Request $request, BloodRequest $bloodRequest): View|RedirectResponse
    {
        $prepared = $this->workflow->prepareCreateData($request->user(), $bloodRequest);

        if ($prepared['existing'] !== null) {
            return redirect()
                ->route('commitments.show', $prepared['existing'])
                ->with('status', 'Anda sudah memiliki komitmen aktif pada permohonan darah ini.');
        }

        return view('donor-commitments.create', $prepared['view_data']);
    }

    public function store(StoreDonorCommitmentRequest $request, BloodRequest $bloodRequest): RedirectResponse
    {
        $result = $this->workflow->createPledge($request->user(), $bloodRequest, $request->validated());

        if (! $result['ok']) {
            $redirect = back()->withInput();

            return isset($result['error_field'])
                ? $redirect->withErrors([$result['error_field'] => $result['error_message']])
                : $redirect->with('warning', $result['warning']);
        }

        $commitment = $result['commitment'];

        return redirect()
            ->route('commitments.show', $commitment)
            ->with('success', 'Terima kasih! Komitmen kesediaan donor Anda ('.$commitment->pledge_code.') telah tercatat dan diteruskan kepada pemohon.');
    }

    public function show(Request $request, DonorCommitment $commitment): View
    {
        return view('donor-commitments.show', $this->workflow->buildShowData($request->user(), $commitment));
    }

    public function confirmArrival(Request $request, DonorCommitment $commitment): RedirectResponse
    {
        $outcome = $this->workflow->confirmArrival($request->user(), $commitment);

        return redirect()
            ->route('commitments.show', $commitment)
            ->with($outcome['flash_type'], $outcome['message']);
    }

    public function cancel(CancelDonorCommitmentRequest $request, DonorCommitment $commitment): RedirectResponse
    {
        $outcome = $this->workflow->cancelCommitment($commitment, (string) $request->validated('cancellation_reason'));

        return redirect()
            ->route('commitments.show', $commitment)
            ->with($outcome['flash_type'], $outcome['message']);
    }
}

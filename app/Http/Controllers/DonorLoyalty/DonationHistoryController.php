<?php

namespace App\Http\Controllers\DonorLoyalty;

use App\Enums\BloodComponent;
use App\Http\Controllers\Controller;
use App\Services\DonorLoyalty\DonationHealthLogService;
use App\Services\DonorLoyalty\DonorCardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DonationHistoryController extends Controller
{
    public function __construct(
        private readonly DonationHealthLogService $healthLogService,
        private readonly DonorCardService $cardService
    ) {}

    /**
     * Display the authenticated donor's verified lifetime donation & vital signs health logbook.
     */
    public function index(Request $request): View
    {
        $donor = $request->user()->load('region');
        $card = $this->cardService->issueOrRetrieveForDonor($donor);
        $card->setRelation('donor', $donor);

        $yearFilter = $request->filled('year') ? (int) $request->query('year') : null;
        $componentFilter = (string) $request->query('component', 'all');
        $effectiveComponent = $componentFilter !== 'all' && in_array($componentFilter, BloodComponent::values(), true)
            ? $componentFilter
            : null;

        $log = $this->healthLogService->buildLifetimeLog($donor, $yearFilter, $effectiveComponent);

        return view('donor-loyalty.history', [
            'donor' => $donor,
            'card' => $card,
            'readiness' => $card->readiness_status,
            'log' => $log,
            'components' => BloodComponent::cases(),
            'filters' => [
                'year' => $yearFilter,
                'component' => $componentFilter,
            ],
        ]);
    }
}

<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\DonorLoyalty\DonorCardService;
use App\Services\DonorLoyalty\DonorMilestoneService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class DonorLoyaltySeeder extends Seeder
{
    /**
     * Issue encrypted E-Donor Cards and evaluate earned milestone badges for seeded donor accounts.
     */
    public function run(): void
    {
        /** @var DonorCardService $cardService */
        $cardService = app(DonorCardService::class);
        $hasMilestones = Schema::hasTable('donor_milestones');
        /** @var DonorMilestoneService|null $milestoneService */
        $milestoneService = $hasMilestones ? app(DonorMilestoneService::class) : null;

        $preferredNumbers = [
            'pendonor@darahconnect.id' => 'DC-CARD-26-000101',
            'relawan.bandung@darahconnect.id' => 'DC-CARD-26-000102',
        ];

        $donors = User::where('role', UserRole::PENDONOR->value)->get();

        foreach ($donors as $donor) {
            $cardService->issueOrRetrieveForDonor(
                $donor,
                $preferredNumbers[$donor->email] ?? null
            );

            if ($milestoneService !== null) {
                $milestoneService->syncAndEvaluateMilestones($donor);
            }
        }
    }
}

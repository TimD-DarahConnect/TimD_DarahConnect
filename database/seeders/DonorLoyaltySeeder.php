<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\DonorLoyalty\DonorCardService;
use Illuminate\Database\Seeder;

class DonorLoyaltySeeder extends Seeder
{
    /**
     * Issue encrypted E-Donor Cards for seeded volunteer donor accounts so digital ID
     * passes and UDD counter verification work immediately out of the box.
     */
    public function run(): void
    {
        /** @var DonorCardService $cardService */
        $cardService = app(DonorCardService::class);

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
        }
    }
}

<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RegionSeeder::class,
            FacilitySeeder::class,
            StaffUserSeeder::class,
            BloodRequestSeeder::class,
            DonorCommitmentSeeder::class,
            DonationScheduleSeeder::class,
            ScreeningQuestionSeeder::class,
            DonorBookingSeeder::class,
        ]);

        $modularSeeders = [
            'Database\\Seeders\\ClinicalDonationSeeder',
            'Database\\Seeders\\BloodInventorySeeder',
            'Database\\Seeders\\TransfusionHandoverSeeder',
            'Database\\Seeders\\InterFacilityTransferSeeder',
            'Database\\Seeders\\DonorLoyaltySeeder',
        ];

        foreach ($modularSeeders as $seederClass) {
            if (class_exists($seederClass)) {
                $this->call($seederClass);
            }
        }
    }
}

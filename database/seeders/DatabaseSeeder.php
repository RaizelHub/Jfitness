<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            JFitnessRatesSeeder::class,
            PaymentMethodSeeder::class,
        ]);
        // DevelopmentAccountSeeder must be run explicitly.
    }
}

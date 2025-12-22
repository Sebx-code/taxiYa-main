<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            VehicleSeeder::class,
            DriverSeeder::class,
            PricingConfigSeeder::class,
            PromoCodeSeeder::class,
            SupportTicketSeeder::class,
            RideSeeder::class,
            ReviewSeeder::class,
            PaymentSeeder::class,
        ]);
        
    }
}

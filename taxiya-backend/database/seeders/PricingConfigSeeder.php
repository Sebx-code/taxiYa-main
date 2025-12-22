<?php

namespace Database\Seeders;

use App\Models\PricingConfig;
use Illuminate\Database\Seeder;

class PricingConfigSeeder extends Seeder
{
    public function run(): void
    {
        PricingConfig::insert([
            [
                'vehicle_type' => 'standard',
                'base_fare' => 500,
                'per_km_rate' => 200,
                'per_minute_rate' => 50,
                'minimum_fare' => 1000,
                'cancellation_fee' => 500
            ],
            [
                'vehicle_type' => 'comfort',
                'base_fare' => 700,
                'per_km_rate' => 300,
                'per_minute_rate' => 70,
                'minimum_fare' => 1500,
                'cancellation_fee' => 700
            ],
            [
                'vehicle_type' => 'vip',
                'base_fare' => 1000,
                'per_km_rate' => 500,
                'per_minute_rate' => 120,
                'minimum_fare' => 3000,
                'cancellation_fee' => 1000
            ]
        ]);
    }
}

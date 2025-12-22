<?php

namespace Database\Seeders;

use App\Models\PromoCode;
use Illuminate\Database\Seeder;

class PromoCodeSeeder extends Seeder
{
    public function run(): void
    {
        PromoCode::create([
            'code' => 'WELCOME1000',
            'type' => 'fixed',
            'value' => 1000,
            'min_ride_amount' => 3000,
            'valid_from' => now(),
            'valid_until' => now()->addMonth(),
            'is_active' => true,
            'description' => 'Bonus de bienvenue'
        ]);
    }
}

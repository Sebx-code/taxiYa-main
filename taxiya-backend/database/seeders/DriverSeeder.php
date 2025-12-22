<?php

namespace Database\Seeders;

use App\Models\Driver;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;

class DriverSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::where('role', 'user')->take(3)->get();
        $vehicles = Vehicle::all();

        foreach ($users as $index => $user) {
            Driver::create([
                'user_id' => $user->id,
                'vehicle_id' => $vehicles[$index]->id ?? null,
                'license_number' => 'LIC-' . rand(10000, 99999),
                'status' => 'available',
                'rating' => 5.00,
                'total_rides' => 0,
                'completed_rides' => 0,
                'cancelled_rides' => 0,
                'total_earnings' => 0,
                'current_balance' => 0,
                'is_approved' => true,
                'is_verified' => true
            ]);
        }
    }
}

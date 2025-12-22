<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Admin
        User::create([
            'name' => 'Admin Taxi',
            'email' => 'admin@taxi.com',
            'phone' => '690000001',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_verified' => true,
            'is_active' => true
        ]);

        // Users
        for ($i = 1; $i <= 10; $i++) {
            User::create([
                'name' => "User $i",
                'email' => "user$i@taxi.com",
                'phone' => '69000001' . $i,
                'password' => Hash::make('password'),
                'role' => 'user',
                'is_verified' => true
            ]);
        }
    }
}

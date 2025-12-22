<?php

namespace Database\Seeders;

use App\Models\Vehicle;
use Illuminate\Database\Seeder;

class VehicleSeeder extends Seeder
{
    public function run(): void
    {
        Vehicle::insert([
            [
                'registration_number' => 'LT-001-AA',
                'type' => 'standard',
                'make' => 'Toyota',
                'model' => 'Corolla',
                'year' => '2020',
                'color' => 'White',
                'seats' => 4
            ],
            [
                'registration_number' => 'LT-002-BB',
                'type' => 'comfort',
                'make' => 'Hyundai',
                'model' => 'Elantra',
                'year' => '2021',
                'color' => 'Black',
                'seats' => 4
            ],
            [
                'registration_number' => 'LT-003-CC',
                'type' => 'vip',
                'make' => 'Mercedes',
                'model' => 'E-Class',
                'year' => '2022',
                'color' => 'Silver',
                'seats' => 4
            ]
        ]);
    }
}

<?php

namespace Database\Seeders;

use App\Models\Ride;
use Illuminate\Database\Seeder;

class RideSeeder extends Seeder
{
    public function run(): void
    {
        Ride::factory()
            ->count(20)
            ->create();

        Ride::factory()
            ->count(15)
            ->completed()
            ->create();

        Ride::factory()
            ->count(10)
            ->inProgress()
            ->create();

        Ride::factory()
            ->count(5)
            ->cancelled()
            ->create();

        Ride::factory()
            ->count(8)
            ->scheduled()
            ->create();
    }
}
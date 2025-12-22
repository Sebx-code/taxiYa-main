<?php

namespace Database\Seeders;

use App\Models\Review;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        Review::factory()
            ->count(30)
            ->create();

        Review::factory()
            ->count(15)
            ->fromDriver()
            ->create();
    }
}
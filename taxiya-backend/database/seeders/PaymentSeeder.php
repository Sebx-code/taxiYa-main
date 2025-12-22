<?php

namespace Database\Seeders;

use App\Models\Payment;
use Illuminate\Database\Seeder;

class PaymentSeeder extends Seeder
{
    public function run(): void
    {
        Payment::factory()
            ->count(50)
            ->create();

        Payment::factory()
            ->count(10)
            ->pending()
            ->create();

        Payment::factory()
            ->count(5)
            ->failed()
            ->create();
    }
}
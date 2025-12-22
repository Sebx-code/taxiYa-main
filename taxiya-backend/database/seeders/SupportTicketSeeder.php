<?php

namespace Database\Seeders;

use App\Models\SupportTicket;
use Illuminate\Database\Seeder;

class SupportTicketSeeder extends Seeder
{
    public function run(): void
    {
        SupportTicket::factory()
            ->count(25)
            ->create();

        SupportTicket::factory()
            ->count(15)
            ->resolved()
            ->create();
    }
}
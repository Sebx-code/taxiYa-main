<?php


namespace Database\Factories;

use App\Models\SupportTicket;
use App\Models\User;
use App\Models\Ride;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class SupportTicketFactory extends Factory
{
    protected $model = SupportTicket::class;

    public function definition(): array
    {
        return [
            'ticket_number' => 'TKT-' . strtoupper(Str::random(8)),
            'user_id' => User::factory(),
            'ride_id' => $this->faker->optional(0.7)->randomElement(Ride::pluck('id')->toArray()),
            'category' => $this->faker->randomElement(['payment', 'driver', 'ride', 'account', 'other']),
            'priority' => $this->faker->randomElement(['low', 'medium', 'high', 'urgent']),
            'status' => 'open',
            'subject' => $this->faker->sentence(),
            'description' => $this->faker->paragraph(),
            'attachments' => null,
            'assigned_to' => null,
            'resolution' => null,
            'resolved_at' => null,
        ];
    }

    /**
     * Indicate that the ticket is resolved.
     */
    public function resolved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'resolved',
            'resolution' => $this->faker->paragraph(),
            'resolved_at' => now(),
        ]);
    }
}
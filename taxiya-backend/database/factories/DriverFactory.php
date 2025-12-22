<?php


namespace Database\Factories;

use App\Models\Driver;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

class DriverFactory extends Factory
{
    protected $model = Driver::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory()->driver(),
            'vehicle_id' => Vehicle::factory(),
            'license_number' => 'LIC-' . $this->faker->unique()->numberBetween(10000, 99999),
            'license_expiry' => $this->faker->dateTimeBetween('+1 year', '+5 years'),
            'status' => 'offline',
            'rating' => $this->faker->randomFloat(2, 4.0, 5.0),
            'total_rides' => $this->faker->numberBetween(0, 500),
            'completed_rides' => $this->faker->numberBetween(0, 450),
            'cancelled_rides' => $this->faker->numberBetween(0, 50),
            'total_earnings' => $this->faker->numberBetween(0, 5000000),
            'current_balance' => $this->faker->numberBetween(0, 500000),
            'is_approved' => true,
            'is_verified' => true,
            'documents' => [
                'id_card' => 'documents/id_card.jpg',
                'license' => 'documents/license.jpg',
                'vehicle_registration' => 'documents/registration.jpg',
            ],
            'acceptance_rate' => $this->faker->randomFloat(2, 80, 100),
            'completion_rate' => $this->faker->randomFloat(2, 85, 100),
            'approved_at' => now(),
            'rejection_reason' => null,
        ];
    }

    /**
     * Indicate that the driver is available.
     */
    public function available(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'available',
        ]);
    }

    /**
     * Indicate that the driver is busy.
     */
    public function busy(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'busy',
        ]);
    }

    /**
     * Indicate that the driver is offline.
     */
    public function offline(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'offline',
        ]);
    }

    /**
     * Indicate that the driver is pending approval.
     */
    public function pendingApproval(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_approved' => false,
            'is_verified' => false,
            'approved_at' => null,
        ]);
    }

    /**
     * Indicate that the driver has high ratings.
     */
    public function topRated(): static
    {
        return $this->state(fn (array $attributes) => [
            'rating' => $this->faker->randomFloat(2, 4.8, 5.0),
            'completed_rides' => $this->faker->numberBetween(200, 1000),
        ]);
    }
}
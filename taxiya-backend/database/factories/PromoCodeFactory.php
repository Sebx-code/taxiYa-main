<?php


namespace Database\Factories;

use App\Models\PromoCode;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class PromoCodeFactory extends Factory
{
    protected $model = PromoCode::class;

    public function definition(): array
    {
        $type = $this->faker->randomElement(['percentage', 'fixed']);
        
        return [
            'code' => strtoupper(Str::random(8)),
            'type' => $type,
            'value' => $type === 'percentage' ? $this->faker->numberBetween(10, 30) : $this->faker->numberBetween(500, 2000),
            'max_discount' => $type === 'percentage' ? $this->faker->numberBetween(1000, 5000) : null,
            'min_ride_amount' => $this->faker->numberBetween(2000, 5000),
            'max_uses' => $this->faker->randomElement([null, 100, 500, 1000]),
            'used_count' => 0,
            'max_uses_per_user' => $this->faker->numberBetween(1, 3),
            'valid_from' => now(),
            'valid_until' => $this->faker->dateTimeBetween('now', '+3 months'),
            'is_active' => true,
            'description' => $this->faker->sentence(),
            'applicable_vehicle_types' => null,
        ];
    }

    /**
     * Indicate that the promo code is expired.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'valid_from' => now()->subMonths(2),
            'valid_until' => now()->subMonth(),
        ]);
    }

    /**
     * Indicate that the promo code is for first ride.
     */
    public function firstRide(): static
    {
        return $this->state(fn (array $attributes) => [
            'code' => 'FIRST' . strtoupper(Str::random(4)),
            'type' => 'fixed',
            'value' => 1000,
            'min_ride_amount' => 3000,
            'max_uses_per_user' => 1,
            'description' => 'Réduction première course',
        ]);
    }
}
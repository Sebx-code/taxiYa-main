<?php


namespace Database\Factories;

use App\Models\PricingConfig;
use Illuminate\Database\Eloquent\Factories\Factory;

class PricingConfigFactory extends Factory
{
    protected $model = PricingConfig::class;

    public function definition(): array
    {
        return [
            'vehicle_type' => $this->faker->randomElement(['standard', 'comfort', 'vip', 'family']),
            'base_fare' => $this->faker->numberBetween(500, 1500),
            'per_km_rate' => $this->faker->numberBetween(150, 500),
            'per_minute_rate' => $this->faker->numberBetween(40, 120),
            'minimum_fare' => $this->faker->numberBetween(1000, 3000),
            'cancellation_fee' => $this->faker->numberBetween(500, 1500),
            'peak_multiplier' => $this->faker->randomFloat(2, 1.2, 2.0),
            'peak_start_time' => '07:00:00',
            'peak_end_time' => '09:00:00',
            'peak_days' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
            'is_active' => true,
        ];
    }
}
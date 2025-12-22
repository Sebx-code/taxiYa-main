<?php

namespace Database\Factories;

use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

class VehicleFactory extends Factory
{
    protected $model = Vehicle::class;

    public function definition(): array
    {
        $makes = ['Toyota', 'Hyundai', 'Mercedes', 'Nissan', 'Honda', 'Volkswagen'];
        $models = [
            'Toyota' => ['Corolla', 'Camry', 'RAV4', 'Highlander'],
            'Hyundai' => ['Elantra', 'Sonata', 'Tucson', 'Santa Fe'],
            'Mercedes' => ['C-Class', 'E-Class', 'S-Class', 'GLE'],
            'Nissan' => ['Sentra', 'Altima', 'Rogue', 'Pathfinder'],
            'Honda' => ['Civic', 'Accord', 'CR-V', 'Pilot'],
            'Volkswagen' => ['Jetta', 'Passat', 'Tiguan', 'Atlas'],
        ];
        
        $colors = ['White', 'Black', 'Silver', 'Gray', 'Blue', 'Red'];
        $types = ['standard', 'comfort', 'vip', 'family'];
        
        $make = $this->faker->randomElement($makes);
        $model = $this->faker->randomElement($models[$make]);

        return [
            'registration_number' => 'LT-' . $this->faker->unique()->numberBetween(100, 999) . '-' . strtoupper($this->faker->lexify('??')),
            'type' => $this->faker->randomElement($types),
            'make' => $make,
            'model' => $model,
            'year' => $this->faker->numberBetween(2018, 2024),
            'color' => $this->faker->randomElement($colors),
            'seats' => $this->faker->randomElement([4, 5, 7]),
            'has_ac' => true,
            'is_active' => true,
            'insurance_number' => 'INS-' . $this->faker->numberBetween(100000, 999999),
            'insurance_expiry' => $this->faker->dateTimeBetween('now', '+2 years'),
            'inspection_expiry' => $this->faker->dateTimeBetween('now', '+1 year'),
            'photos' => [],
            'notes' => null,
        ];
    }

    /**
     * Indicate that the vehicle is a standard type.
     */
    public function standard(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'standard',
            'seats' => 4,
        ]);
    }

    /**
     * Indicate that the vehicle is a comfort type.
     */
    public function comfort(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'comfort',
            'seats' => 4,
        ]);
    }

    /**
     * Indicate that the vehicle is a VIP type.
     */
    public function vip(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'vip',
            'make' => $this->faker->randomElement(['Mercedes', 'BMW', 'Audi']),
            'seats' => 4,
        ]);
    }

    /**
     * Indicate that the vehicle is a family type.
     */
    public function family(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'family',
            'seats' => 7,
        ]);
    }

    /**
     * Indicate that the vehicle is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'email' => $this->faker->unique()->safeEmail(),
            'phone' => '+237' . $this->faker->numberBetween(600000000, 699999999),
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'password' => Hash::make('password'),
            'role' => 'user',
            'address' => $this->faker->address(),
            'latitude' => $this->faker->latitude(3.8, 3.9), // Yaoundé area
            'longitude' => $this->faker->longitude(11.4, 11.6),
            'is_verified' => true,
            'is_online' => false,
            'is_active' => true,
            'preferences' => [
                'language' => 'fr',
                'notifications' => true,
                'sms_notifications' => true,
                'email_notifications' => true,
            ],
            'favorite_addresses' => [],
            'emergency_contact_name' => $this->faker->name(),
            'emergency_contact_phone' => '+237' . $this->faker->numberBetween(600000000, 699999999),
            'fcm_token' => null,
            'device_type' => null,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the user is an admin.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'admin',
            'is_verified' => true,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ]);
    }

    /**
     * Indicate that the user is a driver.
     */
    public function driver(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'driver',
            'is_verified' => true,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ]);
    }

    /**
     * Indicate that the user is online.
     */
    public function online(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_online' => true,
        ]);
    }

    /**
     * Indicate that the user is unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
            'phone_verified_at' => null,
            'is_verified' => false,
        ]);
    }
}

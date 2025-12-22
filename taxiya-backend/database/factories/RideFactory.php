<?php

namespace Database\Factories;

use App\Models\Ride;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class RideFactory extends Factory
{
    protected $model = Ride::class;

    public function definition(): array
    {
        $locations = [
            ['address' => 'Yaoundé Centre', 'lat' => 3.8667, 'lng' => 11.5167],
            ['address' => 'Bastos', 'lat' => 3.8840, 'lng' => 11.5152],
            ['address' => 'Nsimeyong', 'lat' => 3.8485, 'lng' => 11.4931],
            ['address' => 'Omnisport', 'lat' => 3.8518, 'lng' => 11.5093],
            ['address' => 'Mvan', 'lat' => 3.8385, 'lng' => 11.4821],
            ['address' => 'Nlongkak', 'lat' => 3.8712, 'lng' => 11.5245],
        ];

        $pickup = $this->faker->randomElement($locations);
        $destination = $this->faker->randomElement(array_filter($locations, fn($loc) => $loc !== $pickup));
        
        $distance = $this->faker->randomFloat(2, 2, 20);
        $duration = (int) ($distance / 30 * 60); // Average 30 km/h
        $vehicleType = $this->faker->randomElement(['standard', 'comfort', 'vip', 'family']);
        
        $baseFare = [
            'standard' => 500,
            'comfort' => 700,
            'vip' => 1000,
            'family' => 700,
        ][$vehicleType];
        
        $perKmRate = [
            'standard' => 200,
            'comfort' => 300,
            'vip' => 500,
            'family' => 300,
        ][$vehicleType];
        
        $distanceFare = $distance * $perKmRate;
        $timeFare = $duration * 50;
        $totalFare = $baseFare + $distanceFare + $timeFare;

        return [
            'ride_code' => 'TXY-' . strtoupper(Str::random(6)),
            'user_id' => User::factory(),
            'driver_id' => null,
            'vehicle_id' => null,
            'pickup_address' => $pickup['address'],
            'pickup_lat' => $pickup['lat'],
            'pickup_lng' => $pickup['lng'],
            'pickup_details' => null,
            'destination_address' => $destination['address'],
            'destination_lat' => $destination['lat'],
            'destination_lng' => $destination['lng'],
            'destination_details' => null,
            'stops' => null,
            'distance' => $distance,
            'duration' => $duration,
            'base_fare' => $baseFare,
            'distance_fare' => $distanceFare,
            'time_fare' => $timeFare,
            'peak_multiplier' => 1.0,
            'discount' => 0,
            'total_fare' => $totalFare,
            'driver_earnings' => null,
            'commission' => null,
            'status' => 'pending',
            'vehicle_type' => $vehicleType,
            'passengers' => $this->faker->numberBetween(1, 4),
            'luggage' => $this->faker->numberBetween(0, 3),
            'payment_method' => $this->faker->randomElement(['cash', 'mtn_momo', 'orange_money', 'card']),
            'payment_status' => 'pending',
            'payment_reference' => null,
            'scheduled_at' => null,
            'accepted_at' => null,
            'arrived_at' => null,
            'started_at' => null,
            'completed_at' => null,
            'cancelled_at' => null,
            'cancelled_by' => null,
            'cancellation_reason' => null,
            'cancellation_fee' => 0,
            'special_requests' => null,
            'notes' => null,
            'promo_code' => null,
            'promo_discount' => 0,
            'start_otp' => str_pad($this->faker->numberBetween(0, 999999), 6, '0', STR_PAD_LEFT),
            'end_otp' => str_pad($this->faker->numberBetween(0, 999999), 6, '0', STR_PAD_LEFT),
        ];
    }

    /**
     * Indicate that the ride is completed.
     */
    public function completed(): static
    {
        return $this->state(function (array $attributes) {
            $driverId = User::factory()->driver()->create()->id;
            $vehicleId = Vehicle::factory()->create()->id;
            $commissionRate = 20;
            $driverEarnings = $attributes['total_fare'] * (1 - $commissionRate / 100);
            
            return [
                'driver_id' => $driverId,
                'vehicle_id' => $vehicleId,
                'status' => 'completed',
                'driver_earnings' => $driverEarnings,
                'commission' => $attributes['total_fare'] - $driverEarnings,
                'payment_status' => 'completed',
                'accepted_at' => now()->subHours(2),
                'arrived_at' => now()->subHours(2)->addMinutes(10),
                'started_at' => now()->subHours(2)->addMinutes(15),
                'completed_at' => now()->subHour(),
            ];
        });
    }

    /**
     * Indicate that the ride is in progress.
     */
    public function inProgress(): static
    {
        return $this->state(function (array $attributes) {
            $driverId = User::factory()->driver()->create()->id;
            $vehicleId = Vehicle::factory()->create()->id;
            
            return [
                'driver_id' => $driverId,
                'vehicle_id' => $vehicleId,
                'status' => 'started',
                'accepted_at' => now()->subMinutes(30),
                'arrived_at' => now()->subMinutes(20),
                'started_at' => now()->subMinutes(15),
            ];
        });
    }

    /**
     * Indicate that the ride is cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancelled_by' => $attributes['user_id'],
            'cancellation_reason' => 'Changement de plan',
            'cancellation_fee' => 500,
        ]);
    }

    /**
     * Indicate that the ride is scheduled.
     */
    public function scheduled(): static
    {
        return $this->state(fn (array $attributes) => [
            'scheduled_at' => $this->faker->dateTimeBetween('now', '+7 days'),
            'status' => 'pending',
        ]);
    }
}
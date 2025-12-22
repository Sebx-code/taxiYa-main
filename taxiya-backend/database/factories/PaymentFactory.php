<?php


namespace Database\Factories;

use App\Models\Payment;
use App\Models\Ride;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        $ride = Ride::factory()->completed()->create();
        $commissionRate = 20;
        $driverAmount = $ride->total_fare * (1 - $commissionRate / 100);
        $commission = $ride->total_fare - $driverAmount;

        return [
            'transaction_id' => 'PAY-' . strtoupper(Str::random(12)),
            'ride_id' => $ride->id,
            'user_id' => $ride->user_id,
            'driver_id' => $ride->driver_id,
            'method' => $ride->payment_method,
            'amount' => $ride->total_fare,
            'driver_amount' => $driverAmount,
            'commission' => $commission,
            'status' => 'completed',
            'external_reference' => 'EXT-' . $this->faker->uuid(),
            'phone_number' => $this->faker->phoneNumber(),
            'metadata' => null,
            'failure_reason' => null,
            'processed_at' => now(),
        ];
    }

    /**
     * Indicate that the payment is pending.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
            'processed_at' => null,
        ]);
    }

    /**
     * Indicate that the payment failed.
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'failed',
            'failure_reason' => 'Insufficient funds',
            'processed_at' => now(),
        ]);
    }
}
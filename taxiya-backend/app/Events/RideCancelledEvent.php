<?php


namespace App\Events;

use App\Models\Ride;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RideCancelledEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Ride $ride) {}

    public function broadcastOn(): array
    {
        $channels = [
            new PrivateChannel("user.{$this->ride->user_id}"),
            new PrivateChannel("ride.{$this->ride->id}"),
        ];

        if ($this->ride->driver_id) {
            $channels[] = new PrivateChannel("driver.{$this->ride->driver_id}");
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'ride.cancelled';
    }

    public function broadcastWith(): array
    {
        return [
            'ride_id' => $this->ride->id,
            'ride_code' => $this->ride->ride_code,
            'message' => 'Course annulée',
            'cancelled_by' => $this->ride->cancelled_by,
            'cancellation_reason' => $this->ride->cancellation_reason,
            'cancellation_fee' => $this->ride->cancellation_fee,
            'cancelled_at' => $this->ride->cancelled_at,
            'timestamp' => now()->toIso8601String(),
        ];
    }
}
<?php


namespace App\Events;

use App\Models\Ride;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RideCompletedEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Ride $ride) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("user.{$this->ride->user_id}"),
            new PrivateChannel("driver.{$this->ride->driver_id}"),
            new PrivateChannel("ride.{$this->ride->id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'ride.completed';
    }

    public function broadcastWith(): array
    {
        return [
            'ride_id' => $this->ride->id,
            'ride_code' => $this->ride->ride_code,
            'message' => 'Course terminée',
            'total_fare' => $this->ride->total_fare,
            'distance' => $this->ride->distance,
            'duration' => $this->ride->getDurationInMinutes(),
            'completed_at' => $this->ride->completed_at,
            'payment_method' => $this->ride->payment_method,
            'payment_status' => $this->ride->payment_status,
            'timestamp' => now()->toIso8601String(),
        ];
    }
}
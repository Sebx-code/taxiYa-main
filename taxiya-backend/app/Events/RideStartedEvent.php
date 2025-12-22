<?php


namespace App\Events;

use App\Models\Ride;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RideStartedEvent implements ShouldBroadcast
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
        return 'ride.started';
    }

    public function broadcastWith(): array
    {
        return [
            'ride_id' => $this->ride->id,
            'message' => 'Course démarrée',
            'started_at' => $this->ride->started_at,
            'estimated_arrival' => now()->addMinutes($this->ride->duration),
            'timestamp' => now()->toIso8601String(),
        ];
    }
}
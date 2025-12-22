<?php


namespace App\Events;

use App\Models\DriverLocation;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DriverLocationUpdatedEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public DriverLocation $location,
        public ?int $rideId = null
    ) {}

    public function broadcastOn(): array
    {
        $channels = [
            new Channel('driver-locations'), // Public channel for admin
        ];

        // If driver is on a ride, broadcast to passenger
        if ($this->rideId) {
            $channels[] = new PrivateChannel("ride.{$this->rideId}");
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'driver.location.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'driver_id' => $this->location->driver_id,
            'latitude' => $this->location->latitude,
            'longitude' => $this->location->longitude,
            'speed' => $this->location->speed,
            'bearing' => $this->location->bearing,
            'accuracy' => $this->location->accuracy,
            'battery_level' => $this->location->battery_level,
            'recorded_at' => $this->location->recorded_at,
            'timestamp' => now()->toIso8601String(),
        ];
    }
}
<?php


namespace App\Events;

use App\Models\Ride;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RideAcceptedEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Ride $ride) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("user.{$this->ride->user_id}"),
            new PrivateChannel("ride.{$this->ride->id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'ride.accepted';
    }

    public function broadcastWith(): array
    {
        return [
            'ride_id' => $this->ride->id,
            'ride_code' => $this->ride->ride_code,
            'status' => $this->ride->status,
            'driver' => [
                'id' => $this->ride->driver->id,
                'name' => $this->ride->driver->name,
                'phone' => $this->ride->driver->phone,
                'rating' => $this->ride->driver->driver->rating,
                'photo' => $this->ride->driver->avatar_url,
            ],
            'vehicle' => [
                'type' => $this->ride->vehicle->type,
                'make' => $this->ride->vehicle->make,
                'model' => $this->ride->vehicle->model,
                'color' => $this->ride->vehicle->color,
                'registration' => $this->ride->vehicle->registration_number,
            ],
            'accepted_at' => $this->ride->accepted_at,
            'timestamp' => now()->toIso8601String(),
        ];
    }
}
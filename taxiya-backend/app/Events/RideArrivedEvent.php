<?php


namespace App\Events;

use App\Models\Ride;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RideArrivedEvent implements ShouldBroadcast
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
        return 'ride.driver.arrived';
    }

    public function broadcastWith(): array
    {
        return [
            'ride_id' => $this->ride->id,
            'message' => 'Votre chauffeur est arrivé',
            'start_otp' => $this->ride->start_otp,
            'arrived_at' => $this->ride->arrived_at,
            'timestamp' => now()->toIso8601String(),
        ];
    }
}
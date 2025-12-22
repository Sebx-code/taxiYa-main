<?php


namespace App\Events;

use App\Models\Ride;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RideRequestedEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Ride $ride,
        public array $nearbyDrivers
    ) {}

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        $channels = [];
        
        // Broadcast to each nearby driver
        foreach ($this->nearbyDrivers as $driverId) {
            $channels[] = new PrivateChannel("driver.{$driverId}");
        }
        
        return $channels;
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'ride.requested';
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'ride' => [
                'id' => $this->ride->id,
                'ride_code' => $this->ride->ride_code,
                'pickup_address' => $this->ride->pickup_address,
                'pickup_lat' => $this->ride->pickup_lat,
                'pickup_lng' => $this->ride->pickup_lng,
                'destination_address' => $this->ride->destination_address,
                'destination_lat' => $this->ride->destination_lat,
                'destination_lng' => $this->ride->destination_lng,
                'distance' => $this->ride->distance,
                'duration' => $this->ride->duration,
                'total_fare' => $this->ride->total_fare,
                'vehicle_type' => $this->ride->vehicle_type,
                'passengers' => $this->ride->passengers,
                'passenger' => [
                    'name' => $this->ride->user->name,
                    'phone' => $this->ride->user->phone,
                    'rating' => $this->ride->user->getAverageRating(),
                ],
            ],
            'timestamp' => now()->toIso8601String(),
        ];
    }
}
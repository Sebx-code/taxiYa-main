<?php


namespace App\Events;

use App\Models\Ride;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RideStatusUpdatedEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Ride $ride,
        public string $oldStatus
    ) {}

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
        return 'ride.status.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'ride_id' => $this->ride->id,
            'ride_code' => $this->ride->ride_code,
            'old_status' => $this->oldStatus,
            'new_status' => $this->ride->status,
            'message' => $this->getStatusMessage(),
            'timestamp' => now()->toIso8601String(),
        ];
    }

    private function getStatusMessage(): string
    {
        return match($this->ride->status) {
            'accepted' => 'Chauffeur en route vers vous',
            'arrived' => 'Votre chauffeur est arrivé',
            'started' => 'Course en cours',
            'completed' => 'Course terminée',
            'cancelled' => 'Course annulée',
            default => 'Statut mis à jour',
        };
    }
}
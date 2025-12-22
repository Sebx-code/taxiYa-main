<?php


namespace App\Events;

use App\Models\Driver;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DriverStatusChangedEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Driver $driver,
        public string $oldStatus
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("driver.{$this->driver->user_id}"),
            new Channel('driver-locations'), // Admin channel
        ];
    }

    public function broadcastAs(): string
    {
        return 'driver.status.changed';
    }

    public function broadcastWith(): array
    {
        return [
            'driver_id' => $this->driver->user_id,
            'old_status' => $this->oldStatus,
            'new_status' => $this->driver->status,
            'is_online' => $this->driver->user->is_online,
            'timestamp' => now()->toIso8601String(),
        ];
    }
}
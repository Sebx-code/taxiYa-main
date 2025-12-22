<?php


namespace App\Observers;

use App\Events\RideAcceptedEvent;
use App\Events\RideArrivedEvent;
use App\Events\RideCancelledEvent;
use App\Events\RideCompletedEvent;
use App\Events\RideStartedEvent;
use App\Events\RideStatusUpdatedEvent;
use App\Models\Ride;

class RideObserver
{
    /**
     * Handle the Ride "updated" event.
     */
    public function updated(Ride $ride): void
    {
        // Check if status changed
        if ($ride->isDirty('status')) {
            $oldStatus = $ride->getOriginal('status');
            
            // Broadcast status update
            broadcast(new RideStatusUpdatedEvent($ride, $oldStatus))->toOthers();

            // Broadcast specific events based on new status
            match($ride->status) {
                'accepted' => broadcast(new RideAcceptedEvent($ride))->toOthers(),
                'arrived' => broadcast(new RideArrivedEvent($ride))->toOthers(),
                'started' => broadcast(new RideStartedEvent($ride))->toOthers(),
                'completed' => broadcast(new RideCompletedEvent($ride))->toOthers(),
                'cancelled' => broadcast(new RideCancelledEvent($ride))->toOthers(),
                default => null,
            };
        }
    }
}
<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

// Private user channel
Broadcast::channel('user.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});

// Driver channel
Broadcast::channel('driver.{driverId}', function ($user, $driverId) {
    return $user->isDriver() && (int) $user->id === (int) $driverId;
});

// Ride channel (accessible by passenger and assigned driver)
Broadcast::channel('ride.{rideId}', function ($user, $rideId) {
    $ride = \App\Models\Ride::find($rideId);
    return $ride && ($ride->user_id === $user->id || $ride->driver_id === $user->id);
});

// Admin channel
Broadcast::channel('admin', function ($user) {
    return $user->isAdmin();
});

// Driver location updates (admin only)
Broadcast::channel('driver-locations', function ($user) {
    return $user->isAdmin();
});

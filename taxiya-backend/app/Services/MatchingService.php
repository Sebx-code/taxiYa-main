<?php


namespace App\Services;

use App\Models\Driver;
use App\Models\Ride;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Events\RideRequestedEvent;

class MatchingService
{
    public function __construct(
        private NotificationService $notificationService
    ) {}

    /**
     * Find nearby available drivers and notify them
     */
    public function findAndNotifyDrivers(Ride $ride, int $radiusKm = 10): array
    {
        $nearbyDrivers = $this->findNearbyDrivers(
            $ride->pickup_lat,
            $ride->pickup_lng,
            $ride->vehicle_type,
            $radiusKm
        );

        if ($nearbyDrivers->isEmpty()) {
            Log::info("No drivers found for ride {$ride->ride_code}");
            return [];
        }

        // Sort drivers by rating and distance
        $rankedDrivers = $this->rankDrivers($nearbyDrivers, $ride);

        // Notify top 5 drivers
        $notifiedDrivers = [];
        foreach ($rankedDrivers->take(5) as $driver) {
            $this->notificationService->sendRideRequest($driver->user, $ride);
            $notifiedDrivers[] = [
                'driver_id' => $driver->user_id,
                'distance' => $driver->distance,
                'rating' => $driver->rating,
            ];
        }

        Log::info("Notified {count($notifiedDrivers)} drivers for ride {$ride->ride_code}");

        return $notifiedDrivers;
    }

    /**
     * Find nearby available drivers
     */
    public function findNearbyDrivers(
        float $latitude,
        float $longitude,
        string $vehicleType,
        int $radiusKm = 10
    ) {
        return Driver::select('drivers.*')
            ->selectRaw("
                (6371 * acos(cos(radians(?)) 
                * cos(radians(driver_locations.latitude)) 
                * cos(radians(driver_locations.longitude) - radians(?)) 
                + sin(radians(?)) 
                * sin(radians(driver_locations.latitude)))) AS distance
            ", [$latitude, $longitude, $latitude])
            ->join('users', 'drivers.user_id', '=', 'users.id')
            ->join('vehicles', 'drivers.vehicle_id', '=', 'vehicles.id')
            ->join('driver_locations', function($join) {
                $join->on('drivers.user_id', '=', 'driver_locations.driver_id')
                     ->whereRaw('driver_locations.id = (
                         SELECT id FROM driver_locations dl 
                         WHERE dl.driver_id = drivers.user_id 
                         ORDER BY recorded_at DESC 
                         LIMIT 1
                     )');
            })
            ->where('drivers.status', 'available')
            ->where('drivers.is_approved', true)
            ->where('users.is_online', true)
            ->where('users.is_active', true)
            ->where('vehicles.type', $vehicleType)
            ->where('vehicles.is_active', true)
            ->whereRaw('driver_locations.recorded_at >= ?', [now()->subMinutes(10)])
            ->having('distance', '<', $radiusKm)
            ->orderBy('distance')
            ->with(['user', 'vehicle'])
            ->get();
    }

    /**
     * Rank drivers by multiple criteria
     */
    private function rankDrivers($drivers, Ride $ride)
    {
        return $drivers->map(function ($driver) use ($ride) {
            // Calculate score based on multiple factors
            $ratingScore = $driver->rating * 20; // Max 100 points
            $distanceScore = max(0, 100 - ($driver->distance * 10)); // Closer is better
            $acceptanceScore = $driver->acceptance_rate; // Max 100 points
            $completionScore = $driver->completion_rate; // Max 100 points

            // Weighted average
            $driver->matching_score = (
                $ratingScore * 0.4 +
                $distanceScore * 0.3 +
                $acceptanceScore * 0.15 +
                $completionScore * 0.15
            );

            return $driver;
        })->sortByDesc('matching_score');
    }

    /**
     * Assign driver to ride automatically (if no response after timeout)
     */
    public function autoAssignDriver(Ride $ride): ?Driver
    {
        $nearbyDrivers = $this->findNearbyDrivers(
            $ride->pickup_lat,
            $ride->pickup_lng,
            $ride->vehicle_type
        );

        $rankedDrivers = $this->rankDrivers($nearbyDrivers, $ride);
        
        return $rankedDrivers->first();
    }

    /**
     * Check if driver can accept ride
     */
    public function canDriverAcceptRide(Driver $driver, Ride $ride): array
    {
        $reasons = [];

        if (!$driver->isAvailable()) {
            $reasons[] = 'Le chauffeur n\'est pas disponible';
        }

        if (!$driver->is_approved) {
            $reasons[] = 'Le chauffeur n\'est pas approuvé';
        }

        if (!$driver->user->is_online) {
            $reasons[] = 'Le chauffeur est hors ligne';
        }

        if (!$driver->vehicle || !$driver->vehicle->is_active) {
            $reasons[] = 'Le véhicule n\'est pas actif';
        }

        if ($driver->vehicle && $driver->vehicle->type !== $ride->vehicle_type) {
            $reasons[] = 'Le type de véhicule ne correspond pas';
        }

        return [
            'can_accept' => empty($reasons),
            'reasons' => $reasons,
        ];
    }

    /**
     * Get driver statistics for matching algorithm
     */
    public function getDriverStats(Driver $driver): array
    {
        return [
            'rating' => $driver->rating,
            'total_rides' => $driver->total_rides,
            'completed_rides' => $driver->completed_rides,
            'cancelled_rides' => $driver->cancelled_rides,
            'acceptance_rate' => $driver->acceptance_rate,
            'completion_rate' => $driver->completion_rate,
            'average_response_time' => $this->getAverageResponseTime($driver),
        ];
    }

    /**
     * Calculate average response time for driver
     */
    private function getAverageResponseTime(Driver $driver): int
    {
        $rides = Ride::where('driver_id', $driver->user_id)
                    ->whereNotNull('accepted_at')
                    ->latest()
                    ->take(20)
                    ->get();

        if ($rides->isEmpty()) {
            return 0;
        }

        $totalSeconds = $rides->sum(function ($ride) {
            return $ride->created_at->diffInSeconds($ride->accepted_at);
        });

        return (int) ($totalSeconds / $rides->count());
    }
}
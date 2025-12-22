<?php


namespace App\Http\Controllers\Api\Driver;

use App\Http\Controllers\Controller;
use App\Http\Resources\RideResource;
use App\Models\Driver;
use App\Models\DriverLocation;
use App\Models\Ride;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DriverController extends Controller
{
    public function __construct(
        private NotificationService $notificationService
    ) {}

    /**
     * Get driver dashboard stats
     */
    public function dashboard(Request $request): JsonResponse
    {
        $driver = $request->user()->driver;

        if (!$driver) {
            return response()->json([
                'success' => false,
                'message' => 'Profil chauffeur non trouvé'
            ], 404);
        }

        $stats = [
            'today' => [
                'rides' => $driver->rides()->today()->count(),
                'earnings' => $driver->getTodayEarnings(),
                'completed' => $driver->rides()->today()->completed()->count(),
                'cancelled' => $driver->rides()->today()->cancelled()->count(),
            ],
            'week' => [
                'rides' => $driver->rides()->thisWeek()->count(),
                'earnings' => $driver->getWeeklyEarnings(),
            ],
            'month' => [
                'rides' => $driver->rides()->thisMonth()->count(),
                'earnings' => $driver->getMonthlyEarnings(),
            ],
            'overall' => [
                'total_rides' => $driver->total_rides,
                'completed_rides' => $driver->completed_rides,
                'cancelled_rides' => $driver->cancelled_rides,
                'rating' => (float) $driver->rating,
                'acceptance_rate' => (float) $driver->acceptance_rate,
                'completion_rate' => (float) $driver->completion_rate,
                'total_earnings' => (float) $driver->total_earnings,
                'current_balance' => (float) $driver->current_balance,
            ],
            'status' => [
                'online' => $request->user()->is_online,
                'status' => $driver->status,
                'is_approved' => $driver->is_approved,
                'is_verified' => $driver->is_verified,
            ],
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Get pending ride requests
     */
    public function getRideRequests(Request $request): JsonResponse
    {
        $driver = $request->user()->driver;
        
        if (!$driver || !$driver->isAvailable()) {
            return response()->json([
                'success' => false,
                'message' => 'Vous devez être disponible pour recevoir des courses'
            ], 422);
        }

        // Get nearby pending rides
        $rides = Ride::where('status', 'searching')
                    ->where('vehicle_type', $driver->vehicle->type)
                    ->whereNull('driver_id')
                    ->with(['user'])
                    ->get()
                    ->filter(function ($ride) use ($driver) {
                        // Calculate distance from driver's last location
                        $location = $driver->locations()->latest()->first();
                        if (!$location) return false;

                        $distance = $this->calculateDistance(
                            $location->latitude,
                            $location->longitude,
                            $ride->pickup_lat,
                            $ride->pickup_lng
                        );

                        return $distance <= 10; // Within 10km
                    });

        return response()->json([
            'success' => true,
            'data' => RideResource::collection($rides)
        ]);
    }

    /**
     * Accept a ride request
     */
    public function acceptRide(Request $request, Ride $ride): JsonResponse
    {
        $driver = $request->user()->driver;

        if (!$driver) {
            return response()->json([
                'success' => false,
                'message' => 'Profil chauffeur non trouvé'
            ], 404);
        }

        // Check if driver can accept
        if (!$driver->isAvailable()) {
            return response()->json([
                'success' => false,
                'message' => 'Vous devez être disponible pour accepter une course'
            ], 422);
        }

        // Check if ride is still available
        if (!$ride->isSearching() && !$ride->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'Cette course n\'est plus disponible'
            ], 422);
        }

        if ($ride->driver_id) {
            return response()->json([
                'success' => false,
                'message' => 'Cette course a déjà été acceptée'
            ], 422);
        }

        // Accept the ride
        $ride->accept($request->user());
        $driver->increment('total_rides');

        // Notify passenger
        $this->notificationService->sendRideAccepted($ride->user, $ride);

        return response()->json([
            'success' => true,
            'message' => 'Course acceptée avec succès',
            'data' => new RideResource($ride->fresh(['user', 'vehicle']))
        ]);
    }

    /**
     * Mark as arrived at pickup location
     */
    public function markArrived(Request $request, Ride $ride): JsonResponse
    {
        if ($ride->driver_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Non autorisé'
            ], 403);
        }

        if (!$ride->isAccepted()) {
            return response()->json([
                'success' => false,
                'message' => 'Course dans un état invalide'
            ], 422);
        }

        $ride->markAsArrived();
        
        // Notify passenger
        $this->notificationService->sendDriverArrived($ride->user, $ride);

        return response()->json([
            'success' => true,
            'message' => 'Arrivée confirmée',
            'data' => new RideResource($ride)
        ]);
    }

    /**
     * Start the ride
     */
    public function startRide(Request $request, Ride $ride): JsonResponse
    {
        if ($ride->driver_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Non autorisé'
            ], 403);
        }

        $request->validate([
            'otp' => 'required|string|size:6'
        ]);

        // Verify OTP
        if ($request->otp !== $ride->start_otp) {
            return response()->json([
                'success' => false,
                'message' => 'Code OTP invalide'
            ], 422);
        }

        $ride->start();
        
        // Notify passenger
        $this->notificationService->sendRideStarted($ride->user, $ride);

        return response()->json([
            'success' => true,
            'message' => 'Course démarrée',
            'data' => new RideResource($ride)
        ]);
    }

    /**
     * Complete the ride
     */
    public function completeRide(Request $request, Ride $ride): JsonResponse
    {
        if ($ride->driver_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Non autorisé'
            ], 403);
        }

        if (!$ride->isStarted()) {
            return response()->json([
                'success' => false,
                'message' => 'La course doit être démarrée pour être terminée'
            ], 422);
        }

        $ride->complete();
        
        // Notify passenger
        $this->notificationService->sendRideCompleted($ride->user, $ride);

        return response()->json([
            'success' => true,
            'message' => 'Course terminée avec succès',
            'data' => new RideResource($ride->fresh(['user', 'vehicle']))
        ]);
    }

    /**
     * Update driver location
     */
    public function updateLocation(Request $request): JsonResponse
    {
        $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'speed' => 'nullable|numeric',
            'bearing' => 'nullable|integer|between:0,360',
            'accuracy' => 'nullable|numeric',
            'battery_level' => 'nullable|integer|between:0,100',
        ]);

        $location = DriverLocation::create([
            'driver_id' => $request->user()->id,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'speed' => $request->speed ?? 0,
            'bearing' => $request->bearing,
            'accuracy' => $request->accuracy,
            'battery_level' => $request->battery_level,
            'recorded_at' => now(),
        ]);

        // Update user's location
        $request->user()->update([
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
        ]);

        // If driver is on a ride, update ride tracking
        $activeRide = $request->user()->ridesAsDriver()
                             ->whereIn('status', ['accepted', 'arrived', 'started'])
                             ->first();

        if ($activeRide) {
            $activeRide->tracking()->create([
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'speed' => $request->speed ?? 0,
                'bearing' => $request->bearing,
                'recorded_at' => now(),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Position mise à jour'
        ]);

         $activeRide = $request->user()->ridesAsDriver()
                         ->whereIn('status', ['accepted', 'arrived', 'started'])
                         ->first();

    // Broadcast location update
    broadcast(new DriverLocationUpdatedEvent($location, $activeRide?->id))->toOthers();

    return response()->json([
        'success' => true,
        'message' => 'Position mise à jour'
    ]);
    }

    /**
     * Update driver status (online/offline/available)
     */
    public function updateStatus(Request $request): JsonResponse
    {
        $request->validate([
            'status' => 'required|in:available,offline'
        ]);

        $driver = $request->user()->driver;

        if (!$driver) {
            return response()->json([
                'success' => false,
                'message' => 'Profil chauffeur non trouvé'
            ], 404);
        }

        // Check if driver has active ride
        $activeRide = $request->user()->ridesAsDriver()
                             ->whereIn('status', ['accepted', 'arrived', 'started'])
                             ->first();

        if ($activeRide && $request->status === 'offline') {
            return response()->json([
                'success' => false,
                'message' => 'Vous avez une course en cours'
            ], 422);
        }

        if ($request->status === 'available') {
            $driver->setAvailable();
        } else {
            $driver->setOffline();
        }

        return response()->json([
            'success' => true,
            'message' => 'Statut mis à jour',
            'data' => [
                'status' => $driver->status,
                'is_online' => $request->user()->is_online,
            ]
        ]);
    }

    /**
     * Get driver earnings
     */
    public function getEarnings(Request $request): JsonResponse
    {
        $driver = $request->user()->driver;
        
        $period = $request->period ?? 'today'; // today, week, month, all

        $query = $driver->earnings();

        match($period) {
            'today' => $query->today(),
            'week' => $query->thisWeek(),
            'month' => $query->thisMonth(),
            default => null
        };

        $earnings = $query->with('ride')->latest()->get();

        $summary = [
            'total' => $earnings->sum('driver_earnings'),
            'rides_count' => $earnings->count(),
            'average_per_ride' => $earnings->avg('driver_earnings'),
            'pending_payout' => $earnings->where('payout_status', 'pending')->sum('driver_earnings'),
            'completed_payout' => $earnings->where('payout_status', 'completed')->sum('driver_earnings'),
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => $summary,
                'earnings' => $earnings,
            ]
        ]);
    }

    /**
     * Get ride history
     */
    public function rideHistory(Request $request): JsonResponse
    {
        $query = $request->user()->ridesAsDriver();

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->from_date) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->to_date) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        $rides = $query->with(['user', 'vehicle', 'reviews'])
                      ->latest()
                      ->paginate($request->per_page ?? 20);

        return response()->json([
            'success' => true,
            'data' => RideResource::collection($rides),
            'meta' => [
                'current_page' => $rides->currentPage(),
                'last_page' => $rides->lastPage(),
                'per_page' => $rides->perPage(),
                'total' => $rides->total(),
            ]
        ]);
    }

    /**
     * Get active ride
     */
    public function getActiveRide(Request $request): JsonResponse
    {
        $ride = $request->user()->ridesAsDriver()
                       ->whereIn('status', ['accepted', 'arrived', 'started'])
                       ->with(['user', 'vehicle'])
                       ->first();

        if (!$ride) {
            return response()->json([
                'success' => false,
                'message' => 'Aucune course active'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => new RideResource($ride)
        ]);
    }

    /**
     * Calculate distance helper
     */
    private function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371;
        $latFrom = deg2rad($lat1);
        $lonFrom = deg2rad($lon1);
        $latTo = deg2rad($lat2);
        $lonTo = deg2rad($lon2);
        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;
        $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));
        return $angle * $earthRadius;
    }
}
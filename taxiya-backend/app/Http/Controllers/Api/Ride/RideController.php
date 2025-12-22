<?php


namespace App\Http\Controllers\Api\Ride;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ride\CalculateFareRequest;
use App\Http\Requests\Ride\CreateRideRequest;
use App\Http\Resources\RideResource;
use App\Models\Ride;
use App\Models\PromoCode;
use App\Services\MatchingService;
use App\Services\NotificationService;
use App\Services\PricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RideController extends Controller
{
    public function __construct(
        private PricingService $pricingService,
        private MatchingService $matchingService,
        private NotificationService $notificationService
    ) {}

    /**
     * Calculate fare for a ride
     */
    public function calculateFare(CalculateFareRequest $request): JsonResponse
    {
        $fareDetails = $this->pricingService->calculateFare(
            vehicleType: $request->vehicle_type,
            pickupLat: $request->pickup_lat,
            pickupLng: $request->pickup_lng,
            destinationLat: $request->destination_lat,
            destinationLng: $request->destination_lng,
            promoCode: $request->promo_code
        );

        return response()->json([
            'success' => true,
            'data' => $fareDetails
        ]);
    }

    /**
     * Create a new ride request
     */
    public function requestRide(CreateRideRequest $request): JsonResponse
    {
        $user = $request->user();

        // Check if user has an active ride
        $activeRide = $user->ridesAsPassenger()
                          ->whereIn('status', ['pending', 'searching', 'accepted', 'arrived', 'started'])
                          ->first();

        if ($activeRide) {
            return response()->json([
                'success' => false,
                'message' => 'Vous avez déjà une course en cours',
                'data' => new RideResource($activeRide)
            ], 422);
        }

        // Calculate fare
        $fareDetails = $this->pricingService->calculateFare(
            vehicleType: $request->vehicle_type,
            pickupLat: $request->pickup_lat,
            pickupLng: $request->pickup_lng,
            destinationLat: $request->destination_lat,
            destinationLng: $request->destination_lng,
            promoCode: $request->promo_code
        );

        // Apply promo code if valid
        $promoDiscount = 0;
        if ($request->promo_code) {
            $promo = PromoCode::where('code', $request->promo_code)->first();
            if ($promo && $promo->canBeUsedBy($user)) {
                $promoDiscount = $promo->calculateDiscount(
                    $fareDetails['total_fare'],
                    $request->vehicle_type
                );
                $promo->incrementUsage();
            }
        }

        // Create ride
        $ride = Ride::create([
            'user_id' => $user->id,
            'pickup_address' => $request->pickup_address,
            'pickup_lat' => $request->pickup_lat,
            'pickup_lng' => $request->pickup_lng,
            'pickup_details' => $request->pickup_details,
            'destination_address' => $request->destination_address,
            'destination_lat' => $request->destination_lat,
            'destination_lng' => $request->destination_lng,
            'destination_details' => $request->destination_details,
            'stops' => $request->stops,
            'distance' => $fareDetails['distance'],
            'duration' => $fareDetails['estimated_duration'],
            'base_fare' => $fareDetails['base_fare'],
            'distance_fare' => $fareDetails['distance_fare'],
            'time_fare' => $fareDetails['time_fare'],
            'peak_multiplier' => $fareDetails['peak_multiplier'],
            'total_fare' => $fareDetails['total_fare'] - $promoDiscount,
            'vehicle_type' => $request->vehicle_type,
            'passengers' => $request->passengers ?? 1,
            'luggage' => $request->luggage ?? 0,
            'payment_method' => $request->payment_method,
            'scheduled_at' => $request->scheduled_at,
            'special_requests' => $request->special_requests,
            'notes' => $request->notes,
            'promo_code' => $request->promo_code,
            'promo_discount' => $promoDiscount,
            'status' => $request->scheduled_at ? 'pending' : 'searching',
        ]);

        // If not scheduled, find nearby drivers immediately
        if (!$request->scheduled_at) {
            $this->matchingService->findAndNotifyDrivers($ride);
        }

        return response()->json([
            'success' => true,
            'message' => $request->scheduled_at 
                ? 'Course programmée avec succès' 
                : 'Recherche de chauffeur en cours...',
            'data' => new RideResource($ride->load(['user', 'driver', 'vehicle']))
        ], 201);
    }

    /**
     * Get active ride for user
     */
    public function getActiveRide(Request $request): JsonResponse
    {
        $ride = $request->user()
                       ->ridesAsPassenger()
                       ->whereIn('status', ['pending', 'searching', 'accepted', 'arrived', 'started'])
                       ->with(['driver', 'vehicle', 'tracking'])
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
     * Get ride details
     */
    public function show(Request $request, Ride $ride): JsonResponse
    {
        // Check authorization
        if ($ride->user_id !== $request->user()->id && 
            $ride->driver_id !== $request->user()->id &&
            !$request->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Non autorisé'
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => new RideResource($ride->load(['user', 'driver', 'vehicle', 'reviews', 'tracking']))
        ]);
    }

    /**
     * Track ride in real-time
     */
    public function trackRide(Request $request, Ride $ride): JsonResponse
    {
        // Check authorization
        if ($ride->user_id !== $request->user()->id && 
            $ride->driver_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Non autorisé'
            ], 403);
        }

        $tracking = $ride->tracking()
                        ->recent(30)
                        ->ordered()
                        ->get();

        $driverLocation = null;
        if ($ride->driver) {
            $driverLocation = $ride->driver->driverLocations()
                                          ->recent(5)
                                          ->latest()
                                          ->first();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'ride' => new RideResource($ride),
                'tracking' => $tracking,
                'driver_location' => $driverLocation ? [
                    'latitude' => $driverLocation->latitude,
                    'longitude' => $driverLocation->longitude,
                    'speed' => $driverLocation->speed,
                    'bearing' => $driverLocation->bearing,
                    'recorded_at' => $driverLocation->recorded_at,
                ] : null,
            ]
        ]);
    }

    /**
     * Cancel ride
     */
    public function cancelRide(Request $request, Ride $ride): JsonResponse
    {
        // Check authorization
        if ($ride->user_id !== $request->user()->id && 
            $ride->driver_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Non autorisé'
            ], 403);
        }

        if ($ride->isCompleted() || $ride->isCancelled()) {
            return response()->json([
                'success' => false,
                'message' => 'Cette course ne peut pas être annulée'
            ], 422);
        }

        $request->validate([
            'reason' => 'required|string|max:500'
        ]);

        // Calculate cancellation fee if ride was accepted
        $cancellationFee = 0;
        if ($ride->isAccepted() || $ride->isStarted()) {
            $cancellationFee = $this->pricingService->getCancellationFee($ride->vehicle_type);
        }

        $ride->cancel($request->user(), $request->reason);
        $ride->update(['cancellation_fee' => $cancellationFee]);

        // Notify the other party
        $otherUser = $ride->user_id === $request->user()->id ? $ride->driver : $ride->user;
        if ($otherUser) {
            $this->notificationService->sendRideCancelled($otherUser, $ride);
        }

        return response()->json([
            'success' => true,
            'message' => 'Course annulée',
            'data' => [
                'cancellation_fee' => $cancellationFee,
                'ride' => new RideResource($ride->fresh())
            ]
        ]);
    }

    /**
     * Rate ride
     */
    public function rateRide(Request $request, Ride $ride): JsonResponse
    {
        // Check authorization
        if ($ride->user_id !== $request->user()->id && 
            $ride->driver_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Non autorisé'
            ], 403);
        }

        if (!$ride->isCompleted()) {
            return response()->json([
                'success' => false,
                'message' => 'La course doit être terminée pour être notée'
            ], 422);
        }

        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:500',
            'tags' => 'nullable|array',
        ]);

        $reviewee = $ride->user_id === $request->user()->id ? $ride->driver : $ride->user;
        $reviewerType = $ride->user_id === $request->user()->id ? 'user' : 'driver';

        // Check if already reviewed
        $existingReview = $ride->reviews()
                              ->where('reviewer_id', $request->user()->id)
                              ->first();

        if ($existingReview) {
            return response()->json([
                'success' => false,
                'message' => 'Vous avez déjà noté cette course'
            ], 422);
        }

        $review = $ride->reviews()->create([
            'reviewer_id' => $request->user()->id,
            'reviewee_id' => $reviewee->id,
            'reviewer_type' => $reviewerType,
            'rating' => $request->rating,
            'comment' => $request->comment,
            'tags' => $request->tags,
        ]);

        // Update driver rating if reviewee is driver
        if ($reviewerType === 'user' && $reviewee->driver) {
            $reviewee->driver->updateRating();
        }

        return response()->json([
            'success' => true,
            'message' => 'Évaluation enregistrée',
            'data' => $review
        ]);
    }

    /**
     * Get ride history
     */
    public function history(Request $request): JsonResponse
    {
        $query = $request->user()->ridesAsPassenger();

        // Filter by status
        if ($request->status) {
            $query->where('status', $request->status);
        }

        // Filter by date range
        if ($request->from_date) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }
        if ($request->to_date) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        $rides = $query->with(['driver', 'vehicle', 'reviews'])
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
     * Get scheduled rides
     */
    public function scheduledRides(Request $request): JsonResponse
    {
        $rides = $request->user()
                        ->ridesAsPassenger()
                        ->scheduled()
                        ->with(['driver', 'vehicle'])
                        ->orderBy('scheduled_at')
                        ->get();

        return response()->json([
            'success' => true,
            'data' => RideResource::collection($rides)
        ]);
    }

    /**
     * Validate promo code
     */
    public function validatePromoCode(Request $request): JsonResponse
    {
        $request->validate([
            'code' => 'required|string',
            'amount' => 'required|numeric',
            'vehicle_type' => 'required|string',
        ]);

        $promo = PromoCode::where('code', $request->code)->first();

        if (!$promo || !$promo->isValid()) {
            return response()->json([
                'success' => false,
                'message' => 'Code promo invalide ou expiré'
            ], 422);
        }

        if (!$promo->canBeUsedBy($request->user())) {
            return response()->json([
                'success' => false,
                'message' => 'Vous avez déjà utilisé ce code promo'
            ], 422);
        }

        $discount = $promo->calculateDiscount($request->amount, $request->vehicle_type);

        return response()->json([
            'success' => true,
            'message' => 'Code promo valide',
            'data' => [
                'code' => $promo->code,
                'discount' => $discount,
                'final_amount' => $request->amount - $discount,
                'description' => $promo->description,
            ]
        ]);
    }
}
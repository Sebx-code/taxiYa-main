<?php


namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RideResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ride_code' => $this->ride_code,
            'status' => $this->status,
            
            // Pickup information
            'pickup' => [
                'address' => $this->pickup_address,
                'lat' => (float) $this->pickup_lat,
                'lng' => (float) $this->pickup_lng,
                'details' => $this->pickup_details,
            ],
            
            // Destination information
            'destination' => [
                'address' => $this->destination_address,
                'lat' => (float) $this->destination_lat,
                'lng' => (float) $this->destination_lng,
                'details' => $this->destination_details,
            ],
            
            // Additional stops
            'stops' => $this->stops,
            
            // Trip details
            'distance' => (float) $this->distance,
            'duration' => $this->duration,
            'route_summary' => $this->route_summary,
            
            // Fare breakdown
            'fare' => [
                'base' => (float) $this->base_fare,
                'distance' => (float) $this->distance_fare,
                'time' => (float) $this->time_fare,
                'peak_multiplier' => (float) $this->peak_multiplier,
                'discount' => (float) $this->discount,
                'promo_discount' => (float) $this->promo_discount,
                'total' => (float) $this->total_fare,
                'formatted' => $this->formatted_fare,
            ],
            
            // Vehicle and preferences
            'vehicle_type' => $this->vehicle_type,
            'passengers' => $this->passengers,
            'luggage' => $this->luggage,
            
            // Payment
            'payment_method' => $this->payment_method,
            'payment_status' => $this->payment_status,
            
            // Scheduling
            'scheduled_at' => $this->scheduled_at?->format('Y-m-d H:i:s'),
            'is_scheduled' => $this->isScheduled(),
            
            // Timestamps
            'accepted_at' => $this->accepted_at?->format('Y-m-d H:i:s'),
            'arrived_at' => $this->arrived_at?->format('Y-m-d H:i:s'),
            'started_at' => $this->started_at?->format('Y-m-d H:i:s'),
            'completed_at' => $this->completed_at?->format('Y-m-d H:i:s'),
            'cancelled_at' => $this->cancelled_at?->format('Y-m-d H:i:s'),
            
            // Cancellation
            'cancellation_reason' => $this->cancellation_reason,
            'cancellation_fee' => (float) $this->cancellation_fee,
            
            // Additional info
            'special_requests' => $this->special_requests,
            'notes' => $this->notes,
            'promo_code' => $this->promo_code,
            
            // OTP
            'start_otp' => $this->when($this->isAccepted(), $this->start_otp),
            'end_otp' => $this->when($this->isStarted(), $this->end_otp),
            
            // Relationships
            'user' => $this->when($this->relationLoaded('user'), 
                new UserResource($this->user)
            ),
            'driver' => $this->when($this->relationLoaded('driver'), 
                new UserResource($this->driver)
            ),
            'vehicle' => $this->when($this->relationLoaded('vehicle'), 
                new VehicleResource($this->vehicle)
            ),
            'reviews' => $this->when($this->relationLoaded('reviews'), 
                $this->reviews
            ),
            
            // Duration calculation
            'actual_duration' => $this->getDurationInMinutes(),
            
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
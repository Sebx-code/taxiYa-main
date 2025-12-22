<?php


namespace App\Services;

use App\Models\PricingConfig;
use App\Models\PromoCode;

class PricingService
{
    /**
     * Calculate fare for a ride
     */
    public function calculateFare(
        string $vehicleType,
        float $pickupLat,
        float $pickupLng,
        float $destinationLat,
        float $destinationLng,
        ?string $promoCode = null
    ): array {
        // Get pricing configuration
        $config = PricingConfig::where('vehicle_type', $vehicleType)
                              ->where('is_active', true)
                              ->first();

        if (!$config) {
            throw new \Exception("Configuration de prix introuvable pour le type de véhicule: {$vehicleType}");
        }

        // Calculate distance using Haversine formula
        $distance = $this->calculateDistance($pickupLat, $pickupLng, $destinationLat, $destinationLng);
        
        // Estimate duration (average speed 30 km/h in city)
        $estimatedDuration = (int) (($distance / 30) * 60); // minutes

        // Calculate fare components
        $baseFare = $config->base_fare;
        $distanceFare = $distance * $config->per_km_rate;
        $timeFare = $estimatedDuration * $config->per_minute_rate;
        
        // Apply peak multiplier if applicable
        $peakMultiplier = $config->isPeakTime() ? $config->peak_multiplier : 1.0;
        
        // Calculate total before discount
        $subtotal = ($baseFare + $distanceFare + $timeFare) * $peakMultiplier;
        $totalFare = max($subtotal, $config->minimum_fare);

        // Apply promo code discount if provided
        $discount = 0;
        $promoDetails = null;
        if ($promoCode) {
            $promo = PromoCode::where('code', $promoCode)
                             ->where('is_active', true)
                             ->first();
            
            if ($promo && $promo->isValid()) {
                $discount = $promo->calculateDiscount($totalFare, $vehicleType);
                $promoDetails = [
                    'code' => $promo->code,
                    'type' => $promo->type,
                    'value' => $promo->value,
                    'discount' => $discount,
                ];
            }
        }

        return [
            'distance' => round($distance, 2),
            'estimated_duration' => $estimatedDuration,
            'base_fare' => $baseFare,
            'distance_fare' => round($distanceFare, 2),
            'time_fare' => round($timeFare, 2),
            'peak_multiplier' => $peakMultiplier,
            'is_peak_time' => $config->isPeakTime(),
            'subtotal' => round($subtotal, 2),
            'minimum_fare' => $config->minimum_fare,
            'discount' => round($discount, 2),
            'total_fare' => round($totalFare - $discount, 2),
            'promo_details' => $promoDetails,
            'breakdown' => [
                'Base' => number_format($baseFare, 0, ',', ' ') . ' FCFA',
                'Distance (' . round($distance, 2) . ' km)' => number_format($distanceFare, 0, ',', ' ') . ' FCFA',
                'Temps (' . $estimatedDuration . ' min)' => number_format($timeFare, 0, ',', ' ') . ' FCFA',
                'Multiplicateur période pointe' => $peakMultiplier > 1 ? 'x' . $peakMultiplier : '-',
                'Réduction' => $discount > 0 ? '-' . number_format($discount, 0, ',', ' ') . ' FCFA' : '-',
            ],
        ];
    }

    /**
     * Calculate distance between two coordinates using Haversine formula
     */
    public function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371; // km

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

    /**
     * Calculate commission for driver
     */
    public function calculateCommission(float $totalFare, float $commissionRate = 20): array
    {
        $commission = ($totalFare * $commissionRate) / 100;
        $driverEarnings = $totalFare - $commission;

        return [
            'total_fare' => $totalFare,
            'commission_rate' => $commissionRate,
            'commission' => round($commission, 2),
            'driver_earnings' => round($driverEarnings, 2),
        ];
    }

    /**
     * Get cancellation fee for vehicle type
     */
    public function getCancellationFee(string $vehicleType): float
    {
        $config = PricingConfig::where('vehicle_type', $vehicleType)
                              ->where('is_active', true)
                              ->first();

        return $config ? $config->cancellation_fee : 500;
    }

    /**
     * Calculate ETA (Estimated Time of Arrival)
     */
    public function calculateETA(float $distance, float $averageSpeed = 30): int
    {
        // Returns minutes
        return (int) (($distance / $averageSpeed) * 60);
    }

    /**
     * Get all active pricing configurations
     */
    public function getActivePricingConfigs(): array
    {
        return PricingConfig::where('is_active', true)
                          ->get()
                          ->map(function ($config) {
                              return [
                                  'vehicle_type' => $config->vehicle_type,
                                  'base_fare' => $config->base_fare,
                                  'per_km_rate' => $config->per_km_rate,
                                  'per_minute_rate' => $config->per_minute_rate,
                                  'minimum_fare' => $config->minimum_fare,
                                  'is_peak_time' => $config->isPeakTime(),
                                  'peak_multiplier' => $config->peak_multiplier,
                              ];
                          })
                          ->toArray();
    }
}
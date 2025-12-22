<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PricingConfig extends Model
{
    use HasFactory;

    protected $fillable = [
        'vehicle_type',
        'base_fare',
        'per_km_rate',
        'per_minute_rate',
        'minimum_fare',
        'cancellation_fee',
        'peak_multiplier',
        'peak_start_time',
        'peak_end_time',
        'peak_days',
        'is_active',
    ];

    protected $casts = [
        'base_fare' => 'decimal:2',
        'per_km_rate' => 'decimal:2',
        'per_minute_rate' => 'decimal:2',
        'minimum_fare' => 'decimal:2',
        'cancellation_fee' => 'decimal:2',
        'peak_multiplier' => 'decimal:2',
        'peak_days' => 'array',
        'is_active' => 'boolean',
    ];

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForVehicleType($query, $type)
    {
        return $query->where('vehicle_type', $type);
    }

    // Helper Methods
    public function isPeakTime(): bool
    {
        if (!$this->peak_start_time || !$this->peak_end_time) {
            return false;
        }

        $now = now();
        $currentDay = $now->format('l'); // Monday, Tuesday, etc.

        if ($this->peak_days && !in_array($currentDay, $this->peak_days)) {
            return false;
        }

        $currentTime = $now->format('H:i:s');
        return $currentTime >= $this->peak_start_time && $currentTime <= $this->peak_end_time;
    }

    public function calculateFare(float $distance, int $duration, bool $applyPeak = true): float
    {
        $baseFare = $this->base_fare;
        $distanceFare = $distance * $this->per_km_rate;
        $timeFare = $duration * $this->per_minute_rate;

        $totalFare = $baseFare + $distanceFare + $timeFare;

        if ($applyPeak && $this->isPeakTime()) {
            $totalFare *= $this->peak_multiplier;
        }

        return max($totalFare, $this->minimum_fare);
    }
}

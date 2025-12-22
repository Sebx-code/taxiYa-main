<?php


namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DriverResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'license_number' => $this->license_number,
            'license_image' => $this->license_image_url,
            'license_expiry' => $this->license_expiry?->format('Y-m-d'),
            'status' => $this->status,
            'rating' => (float) $this->rating,
            'total_rides' => $this->total_rides,
            'completed_rides' => $this->completed_rides,
            'cancelled_rides' => $this->cancelled_rides,
            'total_earnings' => (float) $this->total_earnings,
            'current_balance' => (float) $this->current_balance,
            'is_approved' => $this->is_approved,
            'is_verified' => $this->is_verified,
            'acceptance_rate' => (float) $this->acceptance_rate,
            'completion_rate' => (float) $this->completion_rate,
            'approved_at' => $this->approved_at?->format('Y-m-d H:i:s'),
            'vehicle' => $this->when($this->relationLoaded('vehicle'), 
                new VehicleResource($this->vehicle)
            ),
            'today_earnings' => $this->getTodayEarnings(),
            'week_earnings' => $this->getWeeklyEarnings(),
            'month_earnings' => $this->getMonthlyEarnings(),
        ];
    }
}
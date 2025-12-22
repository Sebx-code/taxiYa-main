<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PromoCode extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'type',
        'value',
        'max_discount',
        'min_ride_amount',
        'max_uses',
        'used_count',
        'max_uses_per_user',
        'valid_from',
        'valid_until',
        'is_active',
        'description',
        'applicable_vehicle_types',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'max_discount' => 'decimal:2',
        'min_ride_amount' => 'decimal:2',
        'is_active' => 'boolean',
        'valid_from' => 'date',
        'valid_until' => 'date',
        'applicable_vehicle_types' => 'array',
    ];

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
                     ->where('valid_from', '<=', today())
                     ->where('valid_until', '>=', today())
                     ->where(function($q) {
                         $q->whereNull('max_uses')
                           ->orWhereRaw('used_count < max_uses');
                     });
    }

    // Helper Methods
    public function isValid(): bool
    {
        return $this->is_active
               && today()->between($this->valid_from, $this->valid_until)
               && ($this->max_uses === null || $this->used_count < $this->max_uses);
    }

    public function canBeUsedBy(User $user): bool
    {
        if (!$this->isValid()) {
            return false;
        }

        $userUsage = Ride::where('user_id', $user->id)
                         ->where('promo_code', $this->code)
                         ->count();

        return $userUsage < $this->max_uses_per_user;
    }

    public function calculateDiscount(float $amount, string $vehicleType = null): float
    {
        if ($amount < $this->min_ride_amount) {
            return 0;
        }

        if ($this->applicable_vehicle_types && !in_array($vehicleType, $this->applicable_vehicle_types)) {
            return 0;
        }

        if ($this->type === 'percentage') {
            $discount = ($amount * $this->value) / 100;
            if ($this->max_discount) {
                $discount = min($discount, $this->max_discount);
            }
            return round($discount, 2);
        }

        return min($this->value, $amount);
    }

    public function incrementUsage()
    {
        $this->increment('used_count');
    }
}

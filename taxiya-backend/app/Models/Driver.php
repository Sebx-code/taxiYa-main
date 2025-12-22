<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Driver extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'vehicle_id',
        'license_number',
        'license_image',
        'license_expiry',
        'status',
        'rating',
        'total_rides',
        'completed_rides',
        'cancelled_rides',
        'total_earnings',
        'current_balance',
        'is_approved',
        'is_verified',
        'documents',
        'acceptance_rate',
        'completion_rate',
        'approved_at',
        'rejection_reason',
    ];

    protected $casts = [
        'license_expiry' => 'date',
        'rating' => 'decimal:2',
        'total_earnings' => 'decimal:2',
        'current_balance' => 'decimal:2',
        'is_approved' => 'boolean',
        'is_verified' => 'boolean',
        'documents' => 'array',
        'acceptance_rate' => 'decimal:2',
        'completion_rate' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function rides()
    {
        return $this->hasMany(Ride::class, 'driver_id', 'user_id');
    }

    public function locations()
    {
        return $this->hasMany(DriverLocation::class, 'driver_id', 'user_id');
    }

    public function earnings()
    {
        return $this->hasMany(Earning::class, 'driver_id', 'user_id');
    }

    public function driverDocuments()
    {
        return $this->hasMany(DriverDocument::class);
    }

    // Scopes
    public function scopeAvailable($query)
    {
        return $query->where('status', 'available')
                     ->where('is_approved', true)
                     ->whereHas('user', function($q) {
                         $q->where('is_online', true)
                           ->where('is_active', true);
                     });
    }

    public function scopeApproved($query)
    {
        return $query->where('is_approved', true);
    }

    public function scopePendingApproval($query)
    {
        return $query->where('is_approved', false)
                     ->whereNull('rejection_reason');
    }

    public function scopeTopRated($query)
    {
        return $query->where('rating', '>=', 4.5)
                     ->orderBy('rating', 'desc');
    }

    public function scopeNearby($query, $latitude, $longitude, $radiusKm = 10)
    {
        return $query->whereHas('locations', function($q) use ($latitude, $longitude, $radiusKm) {
            $q->selectRaw("
                *, (6371 * acos(cos(radians(?)) 
                * cos(radians(latitude)) 
                * cos(radians(longitude) - radians(?)) 
                + sin(radians(?)) 
                * sin(radians(latitude)))) AS distance
            ", [$latitude, $longitude, $latitude])
            ->having('distance', '<', $radiusKm)
            ->orderBy('distance');
        });
    }

    // Accessors
    public function getLicenseImageUrlAttribute()
    {
        if ($this->license_image) {
            return url('storage/' . $this->license_image);
        }
        return null;
    }

    // Helper Methods
    public function isAvailable(): bool
    {
        return $this->status === 'available' 
               && $this->is_approved 
               && $this->user->is_online
               && $this->user->is_active;
    }

    public function isBusy(): bool
    {
        return $this->status === 'busy';
    }

    public function isOffline(): bool
    {
        return $this->status === 'offline';
    }

    public function setAvailable()
    {
        $this->update(['status' => 'available']);
        $this->user->update(['is_online' => true]);
    }

    public function setBusy()
    {
        $this->update(['status' => 'busy']);
    }

    public function setOffline()
    {
        $this->update(['status' => 'offline']);
        $this->user->update(['is_online' => false]);
    }

    public function updateRating()
    {
        $avgRating = $this->user->reviewsReceived()->avg('rating') ?? 5.0;
        $this->update(['rating' => round($avgRating, 2)]);
    }

    public function updateCompletionRate()
    {
        if ($this->total_rides > 0) {
            $rate = ($this->completed_rides / $this->total_rides) * 100;
            $this->update(['completion_rate' => round($rate, 2)]);
        }
    }

    public function getTodayEarnings()
    {
        return $this->earnings()
                    ->whereDate('created_at', today())
                    ->sum('driver_earnings');
    }

    public function getWeeklyEarnings()
    {
        return $this->earnings()
                    ->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])
                    ->sum('driver_earnings');
    }

    public function getMonthlyEarnings()
    {
        return $this->earnings()
                    ->whereMonth('created_at', now()->month)
                    ->whereYear('created_at', now()->year)
                    ->sum('driver_earnings');
    }
}

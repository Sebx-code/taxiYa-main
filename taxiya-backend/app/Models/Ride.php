<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Ride extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'ride_code',
        'user_id',
        'driver_id',
        'vehicle_id',
        'pickup_address',
        'pickup_lat',
        'pickup_lng',
        'pickup_details',
        'destination_address',
        'destination_lat',
        'destination_lng',
        'destination_details',
        'stops',
        'distance',
        'duration',
        'base_fare',
        'distance_fare',
        'time_fare',
        'peak_multiplier',
        'discount',
        'total_fare',
        'driver_earnings',
        'commission',
        'status',
        'vehicle_type',
        'passengers',
        'luggage',
        'payment_method',
        'payment_status',
        'payment_reference',
        'scheduled_at',
        'accepted_at',
        'arrived_at',
        'started_at',
        'completed_at',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason',
        'cancellation_fee',
        'special_requests',
        'notes',
        'promo_code',
        'promo_discount',
        'start_otp',
        'end_otp',
    ];

    protected $casts = [
        'pickup_lat' => 'decimal:7',
        'pickup_lng' => 'decimal:7',
        'destination_lat' => 'decimal:7',
        'destination_lng' => 'decimal:7',
        'stops' => 'array',
        'distance' => 'decimal:2',
        'base_fare' => 'decimal:2',
        'distance_fare' => 'decimal:2',
        'time_fare' => 'decimal:2',
        'peak_multiplier' => 'decimal:2',
        'discount' => 'decimal:2',
        'total_fare' => 'decimal:2',
        'driver_earnings' => 'decimal:2',
        'commission' => 'decimal:2',
        'cancellation_fee' => 'decimal:2',
        'promo_discount' => 'decimal:2',
        'special_requests' => 'array',
        'scheduled_at' => 'datetime',
        'accepted_at' => 'datetime',
        'arrived_at' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    // Boot
    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($ride) {
            if (!$ride->ride_code) {
                $ride->ride_code = 'TXY-' . strtoupper(Str::random(6));
            }
            if (!$ride->start_otp) {
                $ride->start_otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
            }
            if (!$ride->end_otp) {
                $ride->end_otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
            }
        });
    }

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function driver()
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function payment()
    {
        return $this->hasOne(Payment::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function tracking()
    {
        return $this->hasMany(RideTracking::class);
    }

    public function cancelledByUser()
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function earning()
    {
        return $this->hasOne(Earning::class);
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeSearching($query)
    {
        return $query->where('status', 'searching');
    }

    public function scopeAccepted($query)
    {
        return $query->where('status', 'accepted');
    }

    public function scopeInProgress($query)
    {
        return $query->whereIn('status', ['accepted', 'arrived', 'started']);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeCancelled($query)
    {
        return $query->where('status', 'cancelled');
    }

    public function scopeScheduled($query)
    {
        return $query->whereNotNull('scheduled_at')
                     ->where('scheduled_at', '>', now());
    }

    public function scopeToday($query)
    {
        return $query->whereDate('created_at', today());
    }

    public function scopeThisWeek($query)
    {
        return $query->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]);
    }

    public function scopeThisMonth($query)
    {
        return $query->whereMonth('created_at', now()->month)
                     ->whereYear('created_at', now()->year);
    }

    // Status Checkers
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isSearching(): bool
    {
        return $this->status === 'searching';
    }

    public function isAccepted(): bool
    {
        return $this->status === 'accepted';
    }

    public function isStarted(): bool
    {
        return $this->status === 'started';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function isScheduled(): bool
    {
        return $this->scheduled_at && $this->scheduled_at->isFuture();
    }

    // Status Updaters
    public function markAsSearching()
    {
        $this->update(['status' => 'searching']);
    }

    public function accept(User $driver)
    {
        $this->update([
            'status' => 'accepted',
            'driver_id' => $driver->id,
            'vehicle_id' => $driver->driver->vehicle_id,
            'accepted_at' => now(),
        ]);
        
        if ($driver->driver) {
            $driver->driver->setBusy();
        }
    }

    public function markAsArrived()
    {
        $this->update([
            'status' => 'arrived',
            'arrived_at' => now(),
        ]);
    }

    public function start()
    {
        $this->update([
            'status' => 'started',
            'started_at' => now(),
        ]);
    }

    public function complete()
    {
        $this->update([
            'status' => 'completed',
            'completed_at' => now(),
            'payment_status' => $this->payment_method === 'cash' ? 'completed' : 'pending',
        ]);
        
        if ($this->driver && $this->driver->driver) {
            $this->driver->driver->increment('completed_rides');
            $this->driver->driver->setAvailable();
        }
    }

    public function cancel(User $user, string $reason = null)
    {
        $this->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancelled_by' => $user->id,
            'cancellation_reason' => $reason,
        ]);
        
        if ($this->driver && $this->driver->driver) {
            $this->driver->driver->increment('cancelled_rides');
            $this->driver->driver->setAvailable();
        }
    }

    // Helper Methods
    public function calculateDistance(): float
    {
        $earthRadius = 6371; // km
        
        $latFrom = deg2rad($this->pickup_lat);
        $lonFrom = deg2rad($this->pickup_lng);
        $latTo = deg2rad($this->destination_lat);
        $lonTo = deg2rad($this->destination_lng);
        
        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;
        
        $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));
        
        return round($angle * $earthRadius, 2);
    }

    public function calculateEstimatedDuration(): int
    {
        // Average speed in city: 30 km/h
        $avgSpeed = 30;
        if ($this->distance) {
            return round(($this->distance / $avgSpeed) * 60); // minutes
        }
        return 0;
    }

    public function getDurationInMinutes(): ?int
    {
        if ($this->completed_at && $this->started_at) {
            return $this->started_at->diffInMinutes($this->completed_at);
        }
        return null;
    }

    public function getFormattedFareAttribute(): string
    {
        return number_format($this->total_fare, 0, ',', ' ') . ' FCFA';
    }

    public function getRouteSummaryAttribute(): string
    {
        return "{$this->pickup_address} → {$this->destination_address}";
    }
}

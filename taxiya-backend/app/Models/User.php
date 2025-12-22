<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'avatar',
        'address',
        'latitude',
        'longitude',
        'is_verified',
        'is_online',
        'is_active',
        'preferences',
        'favorite_addresses',
        'emergency_contact_name',
        'emergency_contact_phone',
        'fcm_token',
        'device_type',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'phone_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_verified' => 'boolean',
        'is_online' => 'boolean',
        'is_active' => 'boolean',
        'preferences' => 'array',
        'favorite_addresses' => 'array',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
    ];

    // Relationships
    public function driver()
    {
        return $this->hasOne(Driver::class);
    }

    public function ridesAsPassenger()
    {
        return $this->hasMany(Ride::class, 'user_id');
    }

    public function ridesAsDriver()
    {
        return $this->hasMany(Ride::class, 'driver_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function reviewsGiven()
    {
        return $this->hasMany(Review::class, 'reviewer_id');
    }

    public function reviewsReceived()
    {
        return $this->hasMany(Review::class, 'reviewee_id');
    }

    public function supportTickets()
    {
        return $this->hasMany(SupportTicket::class);
    }

    public function driverLocations()
    {
        return $this->hasMany(DriverLocation::class, 'driver_id');
    }

    public function earnings()
    {
        return $this->hasMany(Earning::class, 'driver_id');
    }

    // Scopes
    public function scopeDrivers($query)
    {
        return $query->where('role', 'driver');
    }

    public function scopePassengers($query)
    {
        return $query->where('role', 'user');
    }

    public function scopeAdmins($query)
    {
        return $query->where('role', 'admin');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOnline($query)
    {
        return $query->where('is_online', true);
    }

    public function scopeVerified($query)
    {
        return $query->where('is_verified', true);
    }

    // Accessors & Mutators
    public function getAvatarUrlAttribute()
    {
        if ($this->avatar) {
            return url('storage/' . $this->avatar);
        }
        return url('images/default-avatar.png');
    }

    public function getFullAddressAttribute()
    {
        return $this->address ?? 'Yaoundé, Cameroun';
    }

    // Helper Methods
    public function isDriver(): bool
    {
        return $this->role === 'driver';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isPassenger(): bool
    {
        return $this->role === 'user';
    }

    public function hasVerifiedEmail(): bool
    {
        return !is_null($this->email_verified_at);
    }

    public function hasVerifiedPhone(): bool
    {
        return !is_null($this->phone_verified_at);
    }

    public function getAverageRating()
    {
        return $this->reviewsReceived()->avg('rating') ?? 5.0;
    }

    public function getTotalRides()
    {
        if ($this->isDriver()) {
            return $this->ridesAsDriver()->whereIn('status', ['completed'])->count();
        }
        return $this->ridesAsPassenger()->whereIn('status', ['completed'])->count();
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RideTracking extends Model
{
    use HasFactory;

    protected $table = 'ride_tracking';

    protected $fillable = [
        'ride_id',
        'latitude',
        'longitude',
        'speed',
        'bearing',
        'recorded_at',
    ];

    protected $casts = [
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'speed' => 'decimal:2',
        'recorded_at' => 'datetime',
    ];

    // Relationships
    public function ride()
    {
        return $this->belongsTo(Ride::class);
    }

    // Scopes
    public function scopeRecent($query, $minutes = 30)
    {
        return $query->where('recorded_at', '>=', now()->subMinutes($minutes));
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('recorded_at', 'asc');
    }
}

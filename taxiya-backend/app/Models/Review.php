<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    use HasFactory;

    protected $fillable = [
        'ride_id',
        'reviewer_id',
        'reviewee_id',
        'reviewer_type',
        'rating',
        'comment',
        'tags',
        'is_visible',
    ];

    protected $casts = [
        'tags' => 'array',
        'is_visible' => 'boolean',
    ];

    // Relationships
    public function ride()
    {
        return $this->belongsTo(Ride::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function reviewee()
    {
        return $this->belongsTo(User::class, 'reviewee_id');
    }

    // Scopes
    public function scopeVisible($query)
    {
        return $query->where('is_visible', true);
    }

    public function scopeForDriver($query, $driverId)
    {
        return $query->where('reviewee_id', $driverId)
                     ->where('reviewer_type', 'user');
    }

    public function scopeForPassenger($query, $passengerId)
    {
        return $query->where('reviewee_id', $passengerId)
                     ->where('reviewer_type', 'driver');
    }

    public function scopeHighRated($query)
    {
        return $query->where('rating', '>=', 4);
    }

    public function scopeLowRated($query)
    {
        return $query->where('rating', '<=', 2);
    }
}

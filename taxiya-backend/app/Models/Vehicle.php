<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehicle extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'registration_number',
        'type',
        'make',
        'model',
        'year',
        'color',
        'seats',
        'has_ac',
        'is_active',
        'insurance_number',
        'insurance_expiry',
        'inspection_expiry',
        'photos',
        'notes',
    ];

    protected $casts = [
        'has_ac' => 'boolean',
        'is_active' => 'boolean',
        'insurance_expiry' => 'date',
        'inspection_expiry' => 'date',
        'photos' => 'array',
    ];

    // Relationships
    public function drivers()
    {
        return $this->hasMany(Driver::class);
    }

    public function rides()
    {
        return $this->hasMany(Ride::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    // Accessors
    public function getDisplayNameAttribute()
    {
        return "{$this->make} {$this->model} ({$this->year})";
    }

    public function getPhotoUrlsAttribute()
    {
        if ($this->photos && is_array($this->photos)) {
            return array_map(function($photo) {
                return url('storage/' . $photo);
            }, $this->photos);
        }
        return [];
    }

    // Helper Methods
    public function isInsuranceValid(): bool
    {
        return $this->insurance_expiry && $this->insurance_expiry->isFuture();
    }

    public function isInspectionValid(): bool
    {
        return $this->inspection_expiry && $this->inspection_expiry->isFuture();
    }

    public function isValidForService(): bool
    {
        return $this->is_active 
               && $this->isInsuranceValid() 
               && $this->isInspectionValid();
    }
}

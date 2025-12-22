<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Earning extends Model
{
    use HasFactory;

    protected $fillable = [
        'driver_id',
        'ride_id',
        'total_fare',
        'commission_rate',
        'commission_amount',
        'driver_earnings',
        'payout_status',
        'payout_date',
        'payout_reference',
    ];

    protected $casts = [
        'total_fare' => 'decimal:2',
        'commission_rate' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'driver_earnings' => 'decimal:2',
        'payout_date' => 'datetime',
    ];

    // Relationships
    public function driver()
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function ride()
    {
        return $this->belongsTo(Ride::class);
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('payout_status', 'pending');
    }

    public function scopeCompleted($query)
    {
        return $query->where('payout_status', 'completed');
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

    // Helper Methods
    public function markAsPaid(string $reference)
    {
        $this->update([
            'payout_status' => 'completed',
            'payout_date' => now(),
            'payout_reference' => $reference,
        ]);
    }
}

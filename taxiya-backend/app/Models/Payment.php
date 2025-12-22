<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_id',
        'ride_id',
        'user_id',
        'driver_id',
        'method',
        'amount',
        'driver_amount',
        'commission',
        'status',
        'external_reference',
        'phone_number',
        'metadata',
        'failure_reason',
        'processed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'driver_amount' => 'decimal:2',
        'commission' => 'decimal:2',
        'metadata' => 'array',
        'processed_at' => 'datetime',
    ];

    // Boot
    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($payment) {
            if (!$payment->transaction_id) {
                $payment->transaction_id = 'PAY-' . strtoupper(Str::random(12));
            }
        });
    }

    // Relationships
    public function ride()
    {
        return $this->belongsTo(Ride::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function driver()
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    public function scopeByMethod($query, $method)
    {
        return $query->where('method', $method);
    }

    // Status Checkers
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isProcessing(): bool
    {
        return $this->status === 'processing';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    // Status Updaters
    public function markAsProcessing()
    {
        $this->update(['status' => 'processing']);
    }

    public function markAsCompleted(string $reference = null)
    {
        $this->update([
            'status' => 'completed',
            'processed_at' => now(),
            'external_reference' => $reference ?? $this->external_reference,
        ]);
        
        // Update ride payment status
        if ($this->ride) {
            $this->ride->update(['payment_status' => 'completed']);
        }
    }

    public function markAsFailed(string $reason = null)
    {
        $this->update([
            'status' => 'failed',
            'failure_reason' => $reason,
            'processed_at' => now(),
        ]);
        
        // Update ride payment status
        if ($this->ride) {
            $this->ride->update(['payment_status' => 'failed']);
        }
    }

    // Helper Methods
    public function isCash(): bool
    {
        return $this->method === 'cash';
    }

    public function isMobileMoney(): bool
    {
        return in_array($this->method, ['mtn_momo', 'orange_money']);
    }

    public function isCard(): bool
    {
        return $this->method === 'card';
    }
}

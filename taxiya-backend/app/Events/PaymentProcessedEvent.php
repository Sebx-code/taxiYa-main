<?php


namespace App\Events;

use App\Models\Payment;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PaymentProcessedEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Payment $payment) {}

    public function broadcastOn(): array
    {
        $channels = [
            new PrivateChannel("user.{$this->payment->user_id}"),
        ];

        if ($this->payment->driver_id) {
            $channels[] = new PrivateChannel("driver.{$this->payment->driver_id}");
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'payment.processed';
    }

    public function broadcastWith(): array
    {
        return [
            'payment_id' => $this->payment->id,
            'transaction_id' => $this->payment->transaction_id,
            'ride_id' => $this->payment->ride_id,
            'amount' => $this->payment->amount,
            'method' => $this->payment->method,
            'status' => $this->payment->status,
            'message' => $this->payment->status === 'completed' 
                ? 'Paiement confirmé' 
                : 'Paiement en cours',
            'processed_at' => $this->payment->processed_at,
            'timestamp' => now()->toIso8601String(),
        ];
    }
}
<?php


namespace App\Services;

use App\Models\Ride;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class NotificationService
{
    /**
     * Send ride request notification to driver
     */
    public function sendRideRequest(User $driver, Ride $ride): void
    {
        try {
            // Send push notification via FCM
            if ($driver->fcm_token) {
                $this->sendPushNotification($driver->fcm_token, [
                    'title' => 'Nouvelle demande de course',
                    'body' => "Course de {$ride->pickup_address} à {$ride->destination_address}",
                    'data' => [
                        'type' => 'ride_request',
                        'ride_id' => $ride->id,
                        'ride_code' => $ride->ride_code,
                        'pickup_address' => $ride->pickup_address,
                        'destination_address' => $ride->destination_address,
                        'fare' => $ride->total_fare,
                        'distance' => $ride->distance,
                    ],
                ]);
            }

            // Send SMS notification
            $this->sendSMS($driver->phone, 
                "Nouvelle course disponible! De {$ride->pickup_address} à {$ride->destination_address}. " .
                "Montant: {$ride->total_fare} FCFA. Ouvrez l'app pour accepter."
            );

            // Create in-app notification
            $driver->notifications()->create([
                'type' => 'ride_request',
                'data' => json_encode([
                    'ride_id' => $ride->id,
                    'message' => 'Nouvelle demande de course',
                ]),
            ]);

        } catch (\Exception $e) {
            Log::error("Failed to send ride request notification: {$e->getMessage()}");
        }
    }

    /**
     * Send ride accepted notification to passenger
     */
    public function sendRideAccepted(User $passenger, Ride $ride): void
    {
        try {
            if ($passenger->fcm_token) {
                $this->sendPushNotification($passenger->fcm_token, [
                    'title' => 'Chauffeur trouvé!',
                    'body' => "{$ride->driver->name} a accepté votre course",
                    'data' => [
                        'type' => 'ride_accepted',
                        'ride_id' => $ride->id,
                        'driver_name' => $ride->driver->name,
                        'driver_phone' => $ride->driver->phone,
                        'vehicle_info' => $ride->vehicle->display_name ?? '',
                    ],
                ]);
            }

            $this->sendSMS($passenger->phone,
                "Votre chauffeur {$ride->driver->name} arrive! " .
                "Véhicule: {$ride->vehicle->display_name}. Tel: {$ride->driver->phone}"
            );

        } catch (\Exception $e) {
            Log::error("Failed to send ride accepted notification: {$e->getMessage()}");
        }
    }

    /**
     * Send driver arrived notification
     */
    public function sendDriverArrived(User $passenger, Ride $ride): void
    {
        try {
            if ($passenger->fcm_token) {
                $this->sendPushNotification($passenger->fcm_token, [
                    'title' => 'Votre chauffeur est arrivé',
                    'body' => "{$ride->driver->name} vous attend",
                    'data' => [
                        'type' => 'driver_arrived',
                        'ride_id' => $ride->id,
                    ],
                ]);
            }

            $this->sendSMS($passenger->phone,
                "Votre chauffeur {$ride->driver->name} est arrivé et vous attend!"
            );

        } catch (\Exception $e) {
            Log::error("Failed to send driver arrived notification: {$e->getMessage()}");
        }
    }

    /**
     * Send ride started notification
     */
    public function sendRideStarted(User $passenger, Ride $ride): void
    {
        try {
            if ($passenger->fcm_token) {
                $this->sendPushNotification($passenger->fcm_token, [
                    'title' => 'Course commencée',
                    'body' => 'Bon voyage!',
                    'data' => [
                        'type' => 'ride_started',
                        'ride_id' => $ride->id,
                    ],
                ]);
            }
        } catch (\Exception $e) {
            Log::error("Failed to send ride started notification: {$e->getMessage()}");
        }
    }

    /**
     * Send ride completed notification
     */
    public function sendRideCompleted(User $passenger, Ride $ride): void
    {
        try {
            if ($passenger->fcm_token) {
                $this->sendPushNotification($passenger->fcm_token, [
                    'title' => 'Course terminée',
                    'body' => 'Merci d\'avoir utilisé TaxiYa! Notez votre chauffeur.',
                    'data' => [
                        'type' => 'ride_completed',
                        'ride_id' => $ride->id,
                        'fare' => $ride->total_fare,
                    ],
                ]);
            }
        } catch (\Exception $e) {
            Log::error("Failed to send ride completed notification: {$e->getMessage()}");
        }
    }

    /**
     * Send ride cancelled notification
     */
    public function sendRideCancelled(User $user, Ride $ride): void
    {
        try {
            if ($user->fcm_token) {
                $this->sendPushNotification($user->fcm_token, [
                    'title' => 'Course annulée',
                    'body' => 'La course a été annulée',
                    'data' => [
                        'type' => 'ride_cancelled',
                        'ride_id' => $ride->id,
                        'reason' => $ride->cancellation_reason,
                    ],
                ]);
            }

            $this->sendSMS($user->phone,
                "Votre course a été annulée. " .
                ($ride->cancellation_fee > 0 ? "Frais d'annulation: {$ride->cancellation_fee} FCFA" : "")
            );

        } catch (\Exception $e) {
            Log::error("Failed to send ride cancelled notification: {$e->getMessage()}");
        }
    }

    /**
     * Send payment confirmation
     */
    public function sendPaymentConfirmation(User $user, Ride $ride): void
    {
        try {
            if ($user->fcm_token) {
                $this->sendPushNotification($user->fcm_token, [
                    'title' => 'Paiement confirmé',
                    'body' => "Paiement de {$ride->total_fare} FCFA confirmé",
                    'data' => [
                        'type' => 'payment_confirmed',
                        'ride_id' => $ride->id,
                        'amount' => $ride->total_fare,
                    ],
                ]);
            }
        } catch (\Exception $e) {
            Log::error("Failed to send payment confirmation: {$e->getMessage()}");
        }
    }

    /**
     * Send verification code
     */
    public function sendVerificationCode(User $user): void
    {
        $code = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
        
        // Store code in cache for verification
        cache()->put("verification_code_{$user->id}", $code, now()->addMinutes(10));

        $this->sendSMS($user->phone,
            "Votre code de vérification TaxiYa: {$code}. Valide 10 minutes."
        );
    }

    /**
     * Send password reset code
     */
    public function sendPasswordResetCode(User $user): void
    {
        $code = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
        
        // Store code in cache
        cache()->put("password_reset_{$user->email}", $code, now()->addMinutes(15));

        $this->sendSMS($user->phone,
            "Code de réinitialisation TaxiYa: {$code}. Valide 15 minutes."
        );
    }

    /**
     * Send push notification via Firebase FCM
     */
    private function sendPushNotification(string $token, array $data): void
    {
        $fcmServerKey = config('services.fcm.server_key');
        
        if (!$fcmServerKey) {
            Log::warning('FCM server key not configured');
            return;
        }

        $notification = [
            'to' => $token,
            'notification' => [
                'title' => $data['title'],
                'body' => $data['body'],
                'sound' => 'default',
            ],
            'data' => $data['data'] ?? [],
        ];

        $headers = [
            'Authorization: key=' . $fcmServerKey,
            'Content-Type: application/json',
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://fcm.googleapis.com/fcm/send');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($notification));
        
        $result = curl_exec($ch);
        
        if ($result === false) {
            Log::error('FCM Error: ' . curl_error($ch));
        }
        
        curl_close($ch);
    }

    /**
     * Send SMS via Twilio
     */
    private function sendSMS(string $to, string $message): void
    {
        try {
            $twilioSid = config('services.twilio.sid');
            $twilioToken = config('services.twilio.token');
            $twilioFrom = config('services.twilio.from');

            if (!$twilioSid || !$twilioToken || !$twilioFrom) {
                Log::warning('Twilio credentials not configured');
                return;
            }

            $twilio = new \Twilio\Rest\Client($twilioSid, $twilioToken);
            
            $twilio->messages->create($to, [
                'from' => $twilioFrom,
                'body' => $message,
            ]);

        } catch (\Exception $e) {
            Log::error("Failed to send SMS: {$e->getMessage()}");
        }
    }
}
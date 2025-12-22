<?php


namespace App\Services;

use App\Models\Payment;
use App\Models\Ride;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(
        private NotificationService $notificationService,
        private PricingService $pricingService
    ) {}

    /**
     * Process payment for a ride
     */
    public function processPayment(Ride $ride, array $paymentData): array
    {
        try {
            // Create payment record
            $payment = $this->createPaymentRecord($ride);

            // Process based on payment method
            $result = match($ride->payment_method) {
                'cash' => $this->processCashPayment($payment),
                'mtn_momo' => $this->processMTNMobileMoney($payment, $paymentData),
                'orange_money' => $this->processOrangeMoney($payment, $paymentData),
                'card' => $this->processCardPayment($payment, $paymentData),
                default => throw new \Exception("Méthode de paiement non supportée: {$ride->payment_method}")
            };

            if ($result['success']) {
                $payment->markAsCompleted($result['reference'] ?? null);
                $ride->update(['payment_status' => 'completed']);
                
                // Create earning record for driver
                $this->createEarningRecord($ride);
                
                // Send confirmation
                $this->notificationService->sendPaymentConfirmation($ride->user, $ride);
            } else {
                $payment->markAsFailed($result['message'] ?? 'Échec du paiement');
                $ride->update(['payment_status' => 'failed']);
            }

            return $result;

        } catch (\Exception $e) {
            Log::error("Payment processing failed: {$e->getMessage()}", [
                'ride_id' => $ride->id,
                'method' => $ride->payment_method,
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Create payment record
     */
    private function createPaymentRecord(Ride $ride): Payment
    {
        $commission = $this->pricingService->calculateCommission(
            $ride->total_fare,
            config('app.driver_commission_percentage', 20)
        );

        return Payment::create([
            'ride_id' => $ride->id,
            'user_id' => $ride->user_id,
            'driver_id' => $ride->driver_id,
            'method' => $ride->payment_method,
            'amount' => $ride->total_fare,
            'driver_amount' => $commission['driver_earnings'],
            'commission' => $commission['commission'],
            'status' => 'processing',
            'phone_number' => $ride->user->phone,
        ]);
    }

    /**
     * Process cash payment
     */
    private function processCashPayment(Payment $payment): array
    {
        // For cash payments, mark as completed immediately
        // Driver will collect cash from passenger
        return [
            'success' => true,
            'message' => 'Paiement en espèces confirmé',
            'reference' => 'CASH-' . Str::random(10),
        ];
    }

    /**
     * Process MTN Mobile Money payment
     */
    private function processMTNMobileMoney(Payment $payment, array $data): array
    {
        try {
            $apiKey = config('services.mtn_momo.api_key');
            $apiSecret = config('services.mtn_momo.api_secret');
            $apiUrl = config('services.mtn_momo.api_url', 'https://api.mtn.cm/collection/v1_0');

            if (!$apiKey || !$apiSecret) {
                Log::warning('MTN Mobile Money credentials not configured');
                return [
                    'success' => false,
                    'message' => 'Configuration MTN Mobile Money manquante',
                ];
            }

            // Validate phone number format
            $phone = $this->formatPhoneNumber($data['phone_number'] ?? $payment->phone_number);

            // Request payment
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->getMTNAccessToken($apiKey, $apiSecret),
                'X-Reference-Id' => $payment->transaction_id,
                'X-Target-Environment' => config('app.env') === 'production' ? 'production' : 'sandbox',
                'Content-Type' => 'application/json',
            ])->post($apiUrl . '/requesttopay', [
                'amount' => (string) $payment->amount,
                'currency' => 'XAF',
                'externalId' => $payment->transaction_id,
                'payer' => [
                    'partyIdType' => 'MSISDN',
                    'partyId' => $phone,
                ],
                'payerMessage' => 'Paiement course TaxiYa',
                'payeeNote' => "Course #{$payment->ride->ride_code}",
            ]);

            if ($response->successful()) {
                // Check transaction status
                $status = $this->checkMTNTransactionStatus($payment->transaction_id, $apiKey, $apiSecret);
                
                if ($status['status'] === 'SUCCESSFUL') {
                    return [
                        'success' => true,
                        'message' => 'Paiement MTN Mobile Money réussi',
                        'reference' => $payment->transaction_id,
                    ];
                } elseif ($status['status'] === 'PENDING') {
                    $payment->update(['status' => 'processing']);
                    return [
                        'success' => false,
                        'message' => 'Paiement en cours de traitement',
                        'pending' => true,
                    ];
                } else {
                    return [
                        'success' => false,
                        'message' => $status['reason'] ?? 'Paiement MTN Mobile Money échoué',
                    ];
                }
            }

            return [
                'success' => false,
                'message' => 'Erreur lors de la demande de paiement MTN',
            ];

        } catch (\Exception $e) {
            Log::error("MTN Mobile Money error: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => 'Erreur de connexion MTN Mobile Money',
            ];
        }
    }

    /**
     * Process Orange Money payment
     */
    private function processOrangeMoney(Payment $payment, array $data): array
    {
        try {
            $apiKey = config('services.orange_money.api_key');
            $apiSecret = config('services.orange_money.api_secret');
            $apiUrl = config('services.orange_money.api_url', 'https://api.orange.com/orange-money-webpay/cm/v1');

            if (!$apiKey || !$apiSecret) {
                Log::warning('Orange Money credentials not configured');
                return [
                    'success' => false,
                    'message' => 'Configuration Orange Money manquante',
                ];
            }

            $phone = $this->formatPhoneNumber($data['phone_number'] ?? $payment->phone_number);

            // Get access token
            $tokenResponse = Http::asForm()->post($apiUrl . '/oauth/token', [
                'grant_type' => 'client_credentials',
            ])->withBasicAuth($apiKey, $apiSecret);

            if (!$tokenResponse->successful()) {
                return [
                    'success' => false,
                    'message' => 'Erreur d\'authentification Orange Money',
                ];
            }

            $accessToken = $tokenResponse->json('access_token');

            // Request payment
            $response = Http::withToken($accessToken)
                ->post($apiUrl . '/webpayment', [
                    'merchant_key' => $apiKey,
                    'currency' => 'XAF',
                    'order_id' => $payment->transaction_id,
                    'amount' => $payment->amount,
                    'return_url' => config('app.url') . '/payment/callback',
                    'cancel_url' => config('app.url') . '/payment/cancel',
                    'notif_url' => config('app.url') . '/api/payments/orange-money/webhook',
                    'lang' => 'fr',
                    'reference' => "TaxiYa-{$payment->ride->ride_code}",
                ]);

            if ($response->successful()) {
                $data = $response->json();
                
                return [
                    'success' => true,
                    'message' => 'Demande de paiement Orange Money initiée',
                    'payment_url' => $data['payment_url'] ?? null,
                    'payment_token' => $data['payment_token'] ?? null,
                    'pending' => true,
                ];
            }

            return [
                'success' => false,
                'message' => 'Erreur lors de la demande de paiement Orange Money',
            ];

        } catch (\Exception $e) {
            Log::error("Orange Money error: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => 'Erreur de connexion Orange Money',
            ];
        }
    }

    /**
     * Process card payment via Flutterwave
     */
    private function processCardPayment(Payment $payment, array $data): array
    {
        try {
            $publicKey = config('services.flutterwave.public_key');
            $secretKey = config('services.flutterwave.secret_key');
            $apiUrl = 'https://api.flutterwave.com/v3';

            if (!$publicKey || !$secretKey) {
                Log::warning('Flutterwave credentials not configured');
                return [
                    'success' => false,
                    'message' => 'Configuration paiement par carte manquante',
                ];
            }

            // Initialize payment
            $response = Http::withToken($secretKey)
                ->post($apiUrl . '/payments', [
                    'tx_ref' => $payment->transaction_id,
                    'amount' => $payment->amount,
                    'currency' => 'XAF',
                    'redirect_url' => config('app.frontend_url') . '/payment/verify',
                    'payment_options' => 'card',
                    'customer' => [
                        'email' => $payment->user->email,
                        'phonenumber' => $payment->user->phone,
                        'name' => $payment->user->name,
                    ],
                    'customizations' => [
                        'title' => 'TaxiYa',
                        'description' => "Paiement course #{$payment->ride->ride_code}",
                        'logo' => config('app.url') . '/logo.png',
                    ],
                ]);

            if ($response->successful()) {
                $data = $response->json('data');
                
                return [
                    'success' => true,
                    'message' => 'Redirection vers la page de paiement',
                    'payment_url' => $data['link'] ?? null,
                    'pending' => true,
                ];
            }

            return [
                'success' => false,
                'message' => 'Erreur lors de l\'initialisation du paiement',
            ];

        } catch (\Exception $e) {
            Log::error("Card payment error: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => 'Erreur de paiement par carte',
            ];
        }
    }

    /**
     * Verify Flutterwave payment
     */
    public function verifyFlutterwavePayment(string $transactionId): array
    {
        try {
            $secretKey = config('services.flutterwave.secret_key');
            $apiUrl = 'https://api.flutterwave.com/v3';

            $response = Http::withToken($secretKey)
                ->get($apiUrl . "/transactions/{$transactionId}/verify");

            if ($response->successful()) {
                $data = $response->json('data');
                
                if ($data['status'] === 'successful' && $data['currency'] === 'XAF') {
                    return [
                        'success' => true,
                        'amount' => $data['amount'],
                        'reference' => $data['flw_ref'],
                    ];
                }
            }

            return [
                'success' => false,
                'message' => 'Paiement non vérifié',
            ];

        } catch (\Exception $e) {
            Log::error("Payment verification error: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => 'Erreur de vérification du paiement',
            ];
        }
    }

    /**
     * Get MTN access token
     */
    private function getMTNAccessToken(string $apiKey, string $apiSecret): string
    {
        $cacheKey = 'mtn_access_token';
        
        if (cache()->has($cacheKey)) {
            return cache()->get($cacheKey);
        }

        try {
            $response = Http::withBasicAuth($apiKey, $apiSecret)
                ->post('https://api.mtn.cm/collection/token/', [
                    'grant_type' => 'client_credentials',
                ]);

            if ($response->successful()) {
                $token = $response->json('access_token');
                $expiresIn = $response->json('expires_in', 3600);
                
                // Cache token for slightly less than expiry time
                cache()->put($cacheKey, $token, now()->addSeconds($expiresIn - 300));
                
                return $token;
            }
        } catch (\Exception $e) {
            Log::error("Failed to get MTN access token: {$e->getMessage()}");
        }

        return '';
    }

    /**
     * Check MTN transaction status
     */
    private function checkMTNTransactionStatus(string $referenceId, string $apiKey, string $apiSecret): array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->getMTNAccessToken($apiKey, $apiSecret),
                'X-Target-Environment' => config('app.env') === 'production' ? 'production' : 'sandbox',
            ])->get("https://api.mtn.cm/collection/v1_0/requesttopay/{$referenceId}");

            if ($response->successful()) {
                return $response->json();
            }

            return ['status' => 'FAILED', 'reason' => 'Unable to check status'];

        } catch (\Exception $e) {
            Log::error("MTN status check error: {$e->getMessage()}");
            return ['status' => 'FAILED', 'reason' => $e->getMessage()];
        }
    }

    /**
     * Create earning record for driver
     */
    private function createEarningRecord(Ride $ride): void
    {
        if (!$ride->driver_id) {
            return;
        }

        $commission = $this->pricingService->calculateCommission(
            $ride->total_fare,
            config('app.driver_commission_percentage', 20)
        );

        $ride->earning()->create([
            'driver_id' => $ride->driver_id,
            'total_fare' => $ride->total_fare,
            'commission_rate' => $commission['commission_rate'],
            'commission_amount' => $commission['commission'],
            'driver_earnings' => $commission['driver_earnings'],
            'payout_status' => 'pending',
        ]);

        // Update driver's total earnings
        $ride->driver->driver->increment('total_earnings', $commission['driver_earnings']);
        $ride->driver->driver->increment('current_balance', $commission['driver_earnings']);
    }

    /**
     * Format phone number to international format
     */
    private function formatPhoneNumber(string $phone): string
    {
        // Remove all non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Add country code if not present
        if (!str_starts_with($phone, '237')) {
            if (str_starts_with($phone, '6')) {
                $phone = '237' . $phone;
            }
        }
        
        return $phone;
    }

    /**
     * Refund payment
     */
    public function refundPayment(Payment $payment, float $amount = null): array
    {
        try {
            $refundAmount = $amount ?? $payment->amount;

            if ($payment->method === 'cash') {
                return [
                    'success' => true,
                    'message' => 'Remboursement en espèces à effectuer manuellement',
                ];
            }

            // Implement refund logic for each payment method
            // This is a simplified version
            Log::info("Refund initiated", [
                'payment_id' => $payment->id,
                'amount' => $refundAmount,
            ]);

            return [
                'success' => true,
                'message' => 'Demande de remboursement initiée',
            ];

        } catch (\Exception $e) {
            Log::error("Refund failed: {$e->getMessage()}");
            return [
                'success' => false,
                'message' => 'Échec du remboursement',
            ];
        }
    }

    /**
     * Get payment methods available for user
     */
    public function getAvailablePaymentMethods(User $user): array
    {
        return [
            [
                'method' => 'cash',
                'name' => 'Espèces',
                'icon' => '💵',
                'available' => true,
            ],
            [
                'method' => 'mtn_momo',
                'name' => 'MTN Mobile Money',
                'icon' => '📱',
                'available' => !empty(config('services.mtn_momo.api_key')),
            ],
            [
                'method' => 'orange_money',
                'name' => 'Orange Money',
                'icon' => '🍊',
                'available' => !empty(config('services.orange_money.api_key')),
            ],
            [
                'method' => 'card',
                'name' => 'Carte bancaire',
                'icon' => '💳',
                'available' => !empty(config('services.flutterwave.public_key')),
            ],
        ];
    }
}
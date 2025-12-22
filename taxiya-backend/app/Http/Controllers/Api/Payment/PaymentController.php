<?php


namespace App\Http\Controllers\Api\Payment;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Ride;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(
        private PaymentService $paymentService
    ) {}

    public function processPayment(Request $request): JsonResponse
    {
        $request->validate([
            'ride_id' => 'required|exists:rides,id',
            'payment_data' => 'required|array',
        ]);

        $ride = Ride::findOrFail($request->ride_id);

        // Verify user owns the ride
        if ($ride->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Non autorisé'
            ], 403);
        }

        $result = $this->paymentService->processPayment($ride, $request->payment_data);

        return response()->json($result);
    }

    public function getPaymentMethods(Request $request): JsonResponse
    {
        $methods = $this->paymentService->getAvailablePaymentMethods($request->user());

        return response()->json([
            'success' => true,
            'data' => $methods
        ]);
    }

    public function paymentHistory(Request $request): JsonResponse
    {
        $payments = $request->user()
                           ->payments()
                           ->with('ride')
                           ->latest()
                           ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $payments
        ]);
    }

    public function verifyPayment(Request $request, string $transactionId): JsonResponse
    {
        $result = $this->paymentService->verifyFlutterwavePayment($transactionId);

        return response()->json($result);
    }

    // Webhooks
    public function mtnWebhook(Request $request): JsonResponse
    {
        // Handle MTN Mobile Money webhook
        return response()->json(['status' => 'received']);
    }

    public function orangeWebhook(Request $request): JsonResponse
    {
        // Handle Orange Money webhook
        return response()->json(['status' => 'received']);
    }

    public function flutterwaveWebhook(Request $request): JsonResponse
    {
        // Handle Flutterwave webhook
        return response()->json(['status' => 'received']);
    }

    public function show(Payment $payment): JsonResponse
    {
        // Verify authorization
        if ($payment->user_id !== auth()->id() && 
            $payment->driver_id !== auth()->id() &&
            !auth()->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Non autorisé'
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $payment->load('ride')
        ]);
    }
}
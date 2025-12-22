<?php

use App\Http\Controllers\Api\Admin\AdminController;
use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Driver\DriverController;
use App\Http\Controllers\Api\Payment\PaymentController;
use App\Http\Controllers\Api\Ride\RideController;
use App\Http\Controllers\Api\User\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application.
| These routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public routes
Route::prefix('v1')->group(function () {
    
    // ==============================================
    // Authentication Routes (Public)
    // ==============================================
    Route::prefix('auth')->group(function () {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login', [AuthController::class, 'login']);
        Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('reset-password', [AuthController::class, 'resetPassword']);
    });

    // ==============================================
    // Protected Routes (Require Authentication)
    // ==============================================
    Route::middleware('auth:sanctum')->group(function () {
        
        // Auth Management
        Route::prefix('auth')->group(function () {
            Route::post('logout', [AuthController::class, 'logout']);
            Route::get('user', [AuthController::class, 'user']);
            Route::post('refresh', [AuthController::class, 'refresh']);
            Route::post('verify-email', [AuthController::class, 'verifyEmail']);
            Route::post('verify-phone', [AuthController::class, 'verifyPhone']);
        });

        // ==============================================
        // User/Passenger Routes
        // ==============================================
        Route::prefix('user')->middleware('role:user')->group(function () {
            // Profile Management
            Route::get('profile', [ProfileController::class, 'show']);
            Route::put('profile', [ProfileController::class, 'update']);
            Route::post('avatar', [ProfileController::class, 'updateAvatar']);
            Route::put('password', [ProfileController::class, 'updatePassword']);
            
            // Preferences
            Route::get('preferences', [ProfileController::class, 'getPreferences']);
            Route::put('preferences', [ProfileController::class, 'updatePreferences']);
            
            // Favorite Addresses
            Route::post('favorite-addresses', [ProfileController::class, 'addFavoriteAddress']);
            Route::delete('favorite-addresses/{id}', [ProfileController::class, 'deleteFavoriteAddress']);
            
            // Dashboard
            Route::get('dashboard-stats', [ProfileController::class, 'dashboardStats']);
            Route::get('recent-trips', [ProfileController::class, 'recentTrips']);
            
            // Account Management
            Route::delete('account', [ProfileController::class, 'deleteAccount']);
        });

        // ==============================================
        // Ride Management Routes
        // ==============================================
        Route::prefix('rides')->group(function () {
            // Calculate fare (available to all authenticated users)
            Route::post('calculate-fare', [RideController::class, 'calculateFare']);
            
            // Promo code validation
            Route::post('validate-promo', [RideController::class, 'validatePromoCode']);
            
            // Passenger-only routes
            Route::middleware('role:user')->group(function () {
                Route::post('request', [RideController::class, 'requestRide']);
                Route::get('active', [RideController::class, 'getActiveRide']);
                Route::get('history', [RideController::class, 'history']);
                Route::get('scheduled', [RideController::class, 'scheduledRides']);
            });
            
            // Routes accessible by both passenger and driver
            Route::get('{ride}', [RideController::class, 'show']);
            Route::get('{ride}/track', [RideController::class, 'trackRide']);
            Route::put('{ride}/cancel', [RideController::class, 'cancelRide']);
            Route::post('{ride}/rate', [RideController::class, 'rateRide']);
        });

        // ==============================================
        // Driver Routes
        // ==============================================
        Route::prefix('driver')->middleware('role:driver')->group(function () {
            // Dashboard & Stats
            Route::get('dashboard', [DriverController::class, 'dashboard']);
            Route::get('earnings', [DriverController::class, 'getEarnings']);
            Route::get('history', [DriverController::class, 'rideHistory']);
            
            // Ride Management
            Route::get('requests', [DriverController::class, 'getRideRequests']);
            Route::get('active-ride', [DriverController::class, 'getActiveRide']);
            Route::post('ride/{ride}/accept', [DriverController::class, 'acceptRide']);
            Route::post('ride/{ride}/arrived', [DriverController::class, 'markArrived']);
            Route::post('ride/{ride}/start', [DriverController::class, 'startRide']);
            Route::post('ride/{ride}/complete', [DriverController::class, 'completeRide']);
            
            // Location & Status
            Route::post('location', [DriverController::class, 'updateLocation']);
            Route::put('status', [DriverController::class, 'updateStatus']);
        });

        // ==============================================
        // Payment Routes
        // ==============================================
        Route::prefix('payments')->group(function () {
            // Process payment
            Route::post('process', [PaymentController::class, 'processPayment']);
            
            // Payment methods
            Route::get('methods', [PaymentController::class, 'getPaymentMethods']);
            Route::post('methods', [PaymentController::class, 'addPaymentMethod']);
            Route::delete('methods/{id}', [PaymentController::class, 'removePaymentMethod']);
            
            // Payment history
            Route::get('history', [PaymentController::class, 'paymentHistory']);
            Route::get('{payment}', [PaymentController::class, 'show']);
            
            // Verify payment (for card payments)
            Route::post('verify/{transactionId}', [PaymentController::class, 'verifyPayment']);
            
            // Webhooks (public - no auth)
            Route::post('webhook/mtn', [PaymentController::class, 'mtnWebhook'])->withoutMiddleware('auth:sanctum');
            Route::post('webhook/orange', [PaymentController::class, 'orangeWebhook'])->withoutMiddleware('auth:sanctum');
            Route::post('webhook/flutterwave', [PaymentController::class, 'flutterwaveWebhook'])->withoutMiddleware('auth:sanctum');
        });

        // ==============================================
        // Admin Routes
        // ==============================================
        Route::prefix('admin')->middleware('role:admin')->group(function () {
            // Dashboard
            Route::get('stats', [AdminController::class, 'getDashboardStats']);
            Route::get('map-data', [AdminController::class, 'getMapData']);
            Route::get('reports', [AdminController::class, 'getReports']);
            
            // Driver Management
            Route::get('drivers', [AdminController::class, 'getDrivers']);
            Route::post('drivers/{driver}/approve', [AdminController::class, 'approveDriver']);
            Route::post('drivers/{driver}/suspend', [AdminController::class, 'suspendDriver']);
            
            // User Management
            Route::get('users', [AdminController::class, 'getUsers']);
            Route::put('users/{user}/status', [AdminController::class, 'updateUserStatus']);
            Route::delete('users/{user}', [AdminController::class, 'deleteUser']);
            
            // Ride Management
            Route::get('rides', [AdminController::class, 'getRides']);
            
            // Support Tickets
            Route::get('tickets', [AdminController::class, 'getTickets']);
            Route::get('tickets/{ticket}', [AdminController::class, 'showTicket']);
            Route::put('tickets/{ticket}/assign', [AdminController::class, 'assignTicket']);
            Route::put('tickets/{ticket}/resolve', [AdminController::class, 'resolveTicket']);
            
            // Promo Codes Management
            Route::apiResource('promo-codes', AdminPromoCodeController::class);
            
            // Pricing Configuration
            Route::apiResource('pricing-configs', AdminPricingController::class);
        });

        // ==============================================
        // Support Ticket Routes (All authenticated users)
        // ==============================================
        Route::prefix('support')->group(function () {
            Route::get('tickets', [SupportTicketController::class, 'index']);
            Route::post('tickets', [SupportTicketController::class, 'store']);
            Route::get('tickets/{ticket}', [SupportTicketController::class, 'show']);
            Route::post('tickets/{ticket}/reply', [SupportTicketController::class, 'reply']);
        });

        // ==============================================
        // Notification Routes
        // ==============================================
        Route::prefix('notifications')->group(function () {
            Route::get('/', [NotificationController::class, 'index']);
            Route::get('unread', [NotificationController::class, 'unread']);
            Route::post('{id}/read', [NotificationController::class, 'markAsRead']);
            Route::post('read-all', [NotificationController::class, 'markAllAsRead']);
            Route::delete('{id}', [NotificationController::class, 'delete']);
        });
    });
});


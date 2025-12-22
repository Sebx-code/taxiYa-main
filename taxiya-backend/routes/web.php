<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'app' => 'TaxiYa API',
        'version' => '1.0.0',
        'status' => 'active',
        'documentation' => url('/api/documentation'),
    ]);
});

// Health check endpoint
Route::get('/health', function () {
    return response()->json([
        'status' => 'healthy',
        'timestamp' => now()->toIso8601String(),
        'database' => \DB::connection()->getPdo() ? 'connected' : 'disconnected',
    ]);
});

// API Documentation (Swagger)
Route::get('/api/documentation', function () {
    return redirect('/api/swagger');
});

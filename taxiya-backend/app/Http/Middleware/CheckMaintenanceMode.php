<?php


namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckMaintenanceMode
{
    /**
     * Handle maintenance mode
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (config('app.maintenance_mode', false)) {
            // Allow admins to bypass maintenance
            if ($request->user()?->isAdmin()) {
                return $next($request);
            }

            return response()->json([
                'success' => false,
                'message' => 'Service temporairement indisponible pour maintenance',
                'maintenance' => true,
                'estimated_time' => config('app.maintenance_eta'),
            ], 503);
        }

        return $next($request);
    }
}
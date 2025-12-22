<?php


namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckDriverApproval
{
    /**
     * Check if driver is approved before allowing access
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user()->isDriver()) {
            return response()->json([
                'success' => false,
                'message' => 'Accès réservé aux chauffeurs'
            ], 403);
        }

        $driver = $request->user()->driver;

        if (!$driver) {
            return response()->json([
                'success' => false,
                'message' => 'Profil chauffeur non trouvé'
            ], 404);
        }

        if (!$driver->is_approved) {
            return response()->json([
                'success' => false,
                'message' => 'Votre compte chauffeur est en attente d\'approbation',
                'data' => [
                    'status' => 'pending_approval',
                    'rejection_reason' => $driver->rejection_reason,
                ]
            ], 403);
        }

        return $next($request);
    }
}
<?php


namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    /**
     * Get user profile
     */
    public function show(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => new UserResource($request->user()->load(['driver.vehicle']))
        ]);
    }

    /**
     * Update user profile
     */
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $request->user()->id,
            'phone' => 'sometimes|string|unique:users,phone,' . $request->user()->id,
            'address' => 'sometimes|string',
            'emergency_contact_name' => 'sometimes|string',
            'emergency_contact_phone' => 'sometimes|string',
        ]);

        $request->user()->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Profil mis à jour avec succès',
            'data' => new UserResource($request->user())
        ]);
    }

    /**
     * Update avatar
     */
    public function updateAvatar(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg|max:2048'
        ]);

        $user = $request->user();

        // Delete old avatar
        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }

        // Store new avatar
        $path = $request->file('avatar')->store('avatars', 'public');
        
        $user->update(['avatar' => $path]);

        return response()->json([
            'success' => true,
            'message' => 'Avatar mis à jour avec succès',
            'data' => [
                'avatar_url' => $user->avatar_url
            ]
        ]);
    }

    /**
     * Update password
     */
    public function updatePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Mot de passe actuel incorrect'
            ], 422);
        }

        $user->update([
            'password' => Hash::make($request->password)
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Mot de passe mis à jour avec succès'
        ]);
    }

    /**
     * Get user preferences
     */
    public function getPreferences(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $request->user()->preferences ?? []
        ]);
    }

    /**
     * Update user preferences
     */
    public function updatePreferences(Request $request): JsonResponse
    {
        $request->validate([
            'preferences' => 'required|array',
        ]);

        $request->user()->update([
            'preferences' => $request->preferences
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Préférences mises à jour avec succès',
            'data' => $request->user()->preferences
        ]);
    }

    /**
     * Add favorite address
     */
    public function addFavoriteAddress(Request $request): JsonResponse
    {
        $request->validate([
            'label' => 'required|string',
            'address' => 'required|string',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        $user = $request->user();
        $favorites = $user->favorite_addresses ?? [];
        
        $favorites[] = [
            'id' => uniqid(),
            'label' => $request->label,
            'address' => $request->address,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
        ];

        $user->update(['favorite_addresses' => $favorites]);

        return response()->json([
            'success' => true,
            'message' => 'Adresse favorite ajoutée',
            'data' => $favorites
        ]);
    }

    /**
     * Delete favorite address
     */
    public function deleteFavoriteAddress(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $favorites = $user->favorite_addresses ?? [];
        
        $favorites = array_filter($favorites, fn($fav) => $fav['id'] !== $id);
        
        $user->update(['favorite_addresses' => array_values($favorites)]);

        return response()->json([
            'success' => true,
            'message' => 'Adresse favorite supprimée'
        ]);
    }

    /**
     * Get dashboard stats
     */
    public function dashboardStats(Request $request): JsonResponse
    {
        $user = $request->user();

        $stats = [
            'total_rides' => $user->ridesAsPassenger()->count(),
            'completed_rides' => $user->ridesAsPassenger()->completed()->count(),
            'total_spent' => $user->ridesAsPassenger()->completed()->sum('total_fare'),
            'average_rating' => $user->getAverageRating(),
            'this_month_rides' => $user->ridesAsPassenger()->thisMonth()->count(),
            'this_month_spent' => $user->ridesAsPassenger()->thisMonth()->sum('total_fare'),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Get recent trips
     */
    public function recentTrips(Request $request): JsonResponse
    {
        $trips = $request->user()
                        ->ridesAsPassenger()
                        ->with(['driver', 'vehicle', 'reviews'])
                        ->latest()
                        ->limit(10)
                        ->get();

        return response()->json([
            'success' => true,
            'data' => $trips
        ]);
    }

    /**
     * Delete account
     */
    public function deleteAccount(Request $request): JsonResponse
    {
        $request->validate([
            'password' => 'required|string',
            'reason' => 'sometimes|string',
        ]);

        $user = $request->user();

        if (!Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Mot de passe incorrect'
            ], 422);
        }

        // Log deletion reason
        // Store reason in a deletions log table if needed

        // Delete user data
        $user->tokens()->delete();
        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'Compte supprimé avec succès'
        ]);
    }
}
<?php


namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\RideResource;
use App\Http\Resources\UserResource;
use App\Models\Driver;
use App\Models\Payment;
use App\Models\Ride;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    /**
     * Get dashboard statistics
     */
    public function getDashboardStats(Request $request): JsonResponse
    {
        $period = $request->period ?? 'today'; // today, week, month, year

        $startDate = match($period) {
            'today' => today(),
            'week' => now()->startOfWeek(),
            'month' => now()->startOfMonth(),
            'year' => now()->startOfYear(),
            default => today()
        };

        $stats = [
            // Overview stats
            'overview' => [
                'total_users' => User::where('role', 'user')->count(),
                'total_drivers' => Driver::count(),
                'active_drivers' => Driver::where('status', '!=', 'offline')->count(),
                'total_rides' => Ride::count(),
                'total_revenue' => Payment::where('status', 'completed')->sum('amount'),
            ],

            // Period stats
            'period' => [
                'rides' => Ride::whereDate('created_at', '>=', $startDate)->count(),
                'completed_rides' => Ride::whereDate('created_at', '>=', $startDate)->completed()->count(),
                'cancelled_rides' => Ride::whereDate('created_at', '>=', $startDate)->cancelled()->count(),
                'revenue' => Payment::whereDate('created_at', '>=', $startDate)
                                   ->where('status', 'completed')
                                   ->sum('amount'),
                'commission' => Payment::whereDate('created_at', '>=', $startDate)
                                      ->where('status', 'completed')
                                      ->sum('commission'),
                'new_users' => User::whereDate('created_at', '>=', $startDate)
                                  ->where('role', 'user')
                                  ->count(),
                'new_drivers' => Driver::whereDate('created_at', '>=', $startDate)->count(),
            ],

            // Today's real-time stats
            'today' => [
                'active_rides' => Ride::whereIn('status', ['searching', 'accepted', 'arrived', 'started'])->count(),
                'online_drivers' => User::where('role', 'driver')->where('is_online', true)->count(),
                'pending_requests' => Ride::where('status', 'searching')->count(),
            ],

            // Top performers
            'top_drivers' => Driver::with('user')
                                  ->orderBy('rating', 'desc')
                                  ->orderBy('total_rides', 'desc')
                                  ->limit(5)
                                  ->get()
                                  ->map(fn($d) => [
                                      'id' => $d->id,
                                      'name' => $d->user->name,
                                      'rating' => $d->rating,
                                      'total_rides' => $d->total_rides,
                                      'earnings' => $d->total_earnings,
                                  ]),

            // Payment methods breakdown
            'payment_methods' => Payment::whereDate('created_at', '>=', $startDate)
                                       ->where('status', 'completed')
                                       ->select('method', DB::raw('count(*) as count'), DB::raw('sum(amount) as total'))
                                       ->groupBy('method')
                                       ->get(),

            // Vehicle types breakdown
            'vehicle_types' => Ride::whereDate('created_at', '>=', $startDate)
                                  ->where('status', 'completed')
                                  ->select('vehicle_type', DB::raw('count(*) as count'))
                                  ->groupBy('vehicle_type')
                                  ->get(),

            // Hourly distribution (for charts)
            'hourly_rides' => Ride::whereDate('created_at', '>=', $startDate)
                                 ->select(DB::raw('HOUR(created_at) as hour'), DB::raw('count(*) as count'))
                                 ->groupBy('hour')
                                 ->orderBy('hour')
                                 ->get(),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Get all drivers with filters
     */
    public function getDrivers(Request $request): JsonResponse
    {
        $query = Driver::with(['user', 'vehicle']);

        // Filter by status
        if ($request->status) {
            $query->where('status', $request->status);
        }

        // Filter by approval status
        if ($request->has('is_approved')) {
            $query->where('is_approved', $request->boolean('is_approved'));
        }

        // Filter by rating
        if ($request->min_rating) {
            $query->where('rating', '>=', $request->min_rating);
        }

        // Search by name
        if ($request->search) {
            $query->whereHas('user', function($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%")
                  ->orWhere('phone', 'like', "%{$request->search}%");
            });
        }

        // Sort
        $sortBy = $request->sort_by ?? 'created_at';
        $sortOrder = $request->sort_order ?? 'desc';
        $query->orderBy($sortBy, $sortOrder);

        $drivers = $query->paginate($request->per_page ?? 20);

        return response()->json([
            'success' => true,
            'data' => $drivers->map(function($driver) {
                return [
                    'id' => $driver->id,
                    'user' => new UserResource($driver->user),
                    'vehicle' => $driver->vehicle,
                    'license_number' => $driver->license_number,
                    'status' => $driver->status,
                    'rating' => $driver->rating,
                    'total_rides' => $driver->total_rides,
                    'completed_rides' => $driver->completed_rides,
                    'total_earnings' => $driver->total_earnings,
                    'is_approved' => $driver->is_approved,
                    'is_verified' => $driver->is_verified,
                    'created_at' => $driver->created_at,
                ];
            }),
            'meta' => [
                'current_page' => $drivers->currentPage(),
                'last_page' => $drivers->lastPage(),
                'per_page' => $drivers->perPage(),
                'total' => $drivers->total(),
            ]
        ]);
    }

    /**
     * Get real-time driver locations for map
     */
    public function getMapData(Request $request): JsonResponse
    {
        $drivers = Driver::with(['user', 'vehicle'])
                        ->where('status', '!=', 'offline')
                        ->whereHas('user', fn($q) => $q->where('is_online', true))
                        ->get()
                        ->map(function($driver) {
                            $location = $driver->locations()->latest()->first();
                            
                            if (!$location) return null;

                            return [
                                'driver_id' => $driver->user_id,
                                'driver_name' => $driver->user->name,
                                'status' => $driver->status,
                                'vehicle_type' => $driver->vehicle->type ?? 'standard',
                                'vehicle_info' => $driver->vehicle->display_name ?? '',
                                'latitude' => $location->latitude,
                                'longitude' => $location->longitude,
                                'speed' => $location->speed,
                                'bearing' => $location->bearing,
                                'battery_level' => $location->battery_level,
                                'last_update' => $location->recorded_at,
                                'rating' => $driver->rating,
                                'total_rides' => $driver->total_rides,
                            ];
                        })
                        ->filter();

        // Get active rides
        $activeRides = Ride::whereIn('status', ['searching', 'accepted', 'arrived', 'started'])
                          ->with(['user', 'driver'])
                          ->get()
                          ->map(function($ride) {
                              return [
                                  'ride_id' => $ride->id,
                                  'ride_code' => $ride->ride_code,
                                  'status' => $ride->status,
                                  'pickup' => [
                                      'lat' => $ride->pickup_lat,
                                      'lng' => $ride->pickup_lng,
                                      'address' => $ride->pickup_address,
                                  ],
                                  'destination' => [
                                      'lat' => $ride->destination_lat,
                                      'lng' => $ride->destination_lng,
                                      'address' => $ride->destination_address,
                                  ],
                                  'passenger' => $ride->user->name,
                                  'driver' => $ride->driver?->name,
                              ];
                          });

        return response()->json([
            'success' => true,
            'data' => [
                'drivers' => $drivers->values(),
                'active_rides' => $activeRides,
                'stats' => [
                    'online_drivers' => $drivers->count(),
                    'available_drivers' => $drivers->where('status', 'available')->count(),
                    'busy_drivers' => $drivers->where('status', 'busy')->count(),
                    'active_rides' => $activeRides->count(),
                ]
            ]
        ]);
    }

    /**
     * Approve driver
     */
    public function approveDriver(Request $request, Driver $driver): JsonResponse
    {
        if ($driver->is_approved) {
            return response()->json([
                'success' => false,
                'message' => 'Ce chauffeur est déjà approuvé'
            ], 422);
        }

        $driver->update([
            'is_approved' => true,
            'is_verified' => true,
            'approved_at' => now(),
            'rejection_reason' => null,
        ]);

        // Send notification to driver
        // TODO: Implement notification

        return response()->json([
            'success' => true,
            'message' => 'Chauffeur approuvé avec succès'
        ]);
    }

    /**
     * Suspend/Reject driver
     */
    public function suspendDriver(Request $request, Driver $driver): JsonResponse
    {
        $request->validate([
            'reason' => 'required|string|max:500'
        ]);

        $driver->update([
            'is_approved' => false,
            'is_verified' => false,
            'rejection_reason' => $request->reason,
            'status' => 'offline',
        ]);

        $driver->user->update([
            'is_active' => false,
            'is_online' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Chauffeur suspendu'
        ]);
    }

    /**
     * Get all rides with filters
     */
    public function getRides(Request $request): JsonResponse
    {
        $query = Ride::with(['user', 'driver', 'vehicle']);

        // Filters
        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->from_date) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->to_date) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        if ($request->search) {
            $query->where(function($q) use ($request) {
                $q->where('ride_code', 'like', "%{$request->search}%")
                  ->orWhereHas('user', fn($q) => $q->where('name', 'like', "%{$request->search}%"))
                  ->orWhereHas('driver', fn($q) => $q->where('name', 'like', "%{$request->search}%"));
            });
        }

        $rides = $query->latest()->paginate($request->per_page ?? 20);

        return response()->json([
            'success' => true,
            'data' => RideResource::collection($rides),
            'meta' => [
                'current_page' => $rides->currentPage(),
                'last_page' => $rides->lastPage(),
                'per_page' => $rides->perPage(),
                'total' => $rides->total(),
            ]
        ]);
    }

    /**
     * Get financial reports
     */
    public function getReports(Request $request): JsonResponse
    {
        $startDate = $request->start_date ?? now()->startOfMonth();
        $endDate = $request->end_date ?? now();

        $report = [
            'revenue' => [
                'total' => Payment::whereBetween('created_at', [$startDate, $endDate])
                                 ->where('status', 'completed')
                                 ->sum('amount'),
                'commission' => Payment::whereBetween('created_at', [$startDate, $endDate])
                                      ->where('status', 'completed')
                                      ->sum('commission'),
                'driver_earnings' => Payment::whereBetween('created_at', [$startDate, $endDate])
                                           ->where('status', 'completed')
                                           ->sum('driver_amount'),
            ],
            'rides' => [
                'total' => Ride::whereBetween('created_at', [$startDate, $endDate])->count(),
                'completed' => Ride::whereBetween('created_at', [$startDate, $endDate])->completed()->count(),
                'cancelled' => Ride::whereBetween('created_at', [$startDate, $endDate])->cancelled()->count(),
                'average_fare' => Ride::whereBetween('created_at', [$startDate, $endDate])
                                     ->completed()
                                     ->avg('total_fare'),
            ],
            'payment_methods' => Payment::whereBetween('created_at', [$startDate, $endDate])
                                       ->where('status', 'completed')
                                       ->select('method', 
                                               DB::raw('count(*) as count'), 
                                               DB::raw('sum(amount) as total'),
                                               DB::raw('sum(commission) as commission'))
                                       ->groupBy('method')
                                       ->get(),
            'daily_breakdown' => Ride::whereBetween('created_at', [$startDate, $endDate])
                                    ->completed()
                                    ->select(
                                        DB::raw('DATE(created_at) as date'),
                                        DB::raw('count(*) as rides'),
                                        DB::raw('sum(total_fare) as revenue')
                                    )
                                    ->groupBy('date')
                                    ->orderBy('date')
                                    ->get(),
        ];

        return response()->json([
            'success' => true,
            'data' => $report
        ]);
    }

    /**
     * Get all users
     */
    public function getUsers(Request $request): JsonResponse
    {
        $query = User::where('role', 'user');

        if ($request->search) {
            $query->where(function($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%")
                  ->orWhere('phone', 'like', "%{$request->search}%");
            });
        }

        if ($request->has('is_verified')) {
            $query->where('is_verified', $request->boolean('is_verified'));
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $users = $query->latest()->paginate($request->per_page ?? 20);

        return response()->json([
            'success' => true,
            'data' => UserResource::collection($users),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ]
        ]);
    }

    /**
     * Update user status
     */
    public function updateUserStatus(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'is_active' => 'required|boolean'
        ]);

        $user->update(['is_active' => $request->is_active]);

        return response()->json([
            'success' => true,
            'message' => $request->is_active ? 'Utilisateur activé' : 'Utilisateur désactivé'
        ]);
    }

    /**
     * Delete user
     */
    public function deleteUser(Request $request, User $user): JsonResponse
    {
        if ($user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Impossible de supprimer un administrateur'
            ], 422);
        }

        // Check for active rides
        $activeRides = $user->ridesAsPassenger()
                           ->whereIn('status', ['searching', 'accepted', 'arrived', 'started'])
                           ->exists();

        if ($activeRides) {
            return response()->json([
                'success' => false,
                'message' => 'L\'utilisateur a des courses en cours'
            ], 422);
        }

        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'Utilisateur supprimé'
        ]);
    }
}
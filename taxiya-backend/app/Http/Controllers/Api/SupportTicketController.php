<?php


namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupportTicketController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tickets = $request->user()
                          ->supportTickets()
                          ->latest()
                          ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $tickets
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'category' => 'required|in:payment,driver,ride,account,other',
            'subject' => 'required|string|max:255',
            'description' => 'required|string',
            'ride_id' => 'nullable|exists:rides,id',
        ]);

        $ticket = $request->user()->supportTickets()->create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Ticket créé avec succès',
            'data' => $ticket
        ], 201);
    }

    public function show(SupportTicket $ticket): JsonResponse
    {
        if ($ticket->user_id !== auth()->id() && !auth()->user()->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Non autorisé'
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $ticket
        ]);
    }
}
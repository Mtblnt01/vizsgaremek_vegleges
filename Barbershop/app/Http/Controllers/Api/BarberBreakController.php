<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Barber;
use App\Models\BarberBreak;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BarberBreakController extends Controller
{
    /**
     * List all breaks for a specific barber.
     */
    public function index(int $barberId): JsonResponse
    {
        $breaks = BarberBreak::where('barber_id', $barberId)
            ->orderBy('start_at')
            ->get();

        return response()->json($breaks);
    }

    /**
     * Create a new break for a barber (admin or own barber).
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'barber_id' => 'nullable|exists:barbers,id',
            'title' => 'required|string|max:255',
            'start_at' => 'required|date',
            'end_at' => 'required|date|after:start_at',
            'recurring' => 'boolean',
        ]);

        // If barber role, force barber_id to own barber
        if ($user->role === 'barber') {
            $barber = Barber::where('user_id', $user->id)->first();
            if (!$barber) {
                return response()->json(['message' => 'Nincs hozzárendelt borbély profil.'], 404);
            }
            $validated['barber_id'] = $barber->id;
        }

        if (empty($validated['barber_id'])) {
            return response()->json(['message' => 'barber_id szükséges.'], 422);
        }

        $break = BarberBreak::create($validated);

        return response()->json([
            'message' => 'Szünet sikeresen létrehozva.',
            'break' => $break,
        ], 201);
    }

    /**
     * Update a break (admin or own barber).
     */
    public function update(Request $request, BarberBreak $barberBreak): JsonResponse
    {
        $user = $request->user();

        // If barber role, check ownership
        if ($user->role === 'barber') {
            $barber = Barber::where('user_id', $user->id)->first();
            if (!$barber || $barberBreak->barber_id !== $barber->id) {
                return response()->json(['message' => 'Hozzáférés megtagadva.'], 403);
            }
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'start_at' => 'required|date',
            'end_at' => 'required|date|after:start_at',
            'recurring' => 'boolean',
        ]);

        $barberBreak->update($validated);

        return response()->json([
            'message' => 'Szünet frissítve.',
            'break' => $barberBreak->fresh(),
        ]);
    }

    /**
     * Delete a break (admin or own barber).
     */
    public function destroy(Request $request, BarberBreak $barberBreak): JsonResponse
    {
        $user = $request->user();

        // If barber role, check ownership
        if ($user->role === 'barber') {
            $barber = Barber::where('user_id', $user->id)->first();
            if (!$barber || $barberBreak->barber_id !== $barber->id) {
                return response()->json(['message' => 'Hozzáférés megtagadva.'], 403);
            }
        }

        $barberBreak->delete();

        return response()->json([
            'message' => 'Szünet törölve.',
        ]);
    }
}

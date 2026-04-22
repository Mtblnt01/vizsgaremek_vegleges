<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Barber;
use App\Models\BarberBreak;
use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BarberBookingController extends Controller
{

    private function getBarberForUser(Request $request): ?Barber
    {
        return Barber::where('user_id', $request->user()->id)->first();
    }

    
    public function me(Request $request): JsonResponse
    {
        $barber = $this->getBarberForUser($request);

        if (!$barber) {
            return response()->json(['message' => 'Nincs hozzárendelt borbély profil.'], 404);
        }

        return response()->json($barber);
    }

   
    public function index(Request $request): JsonResponse
    {
        $barber = $this->getBarberForUser($request);

        if (!$barber) {
            return response()->json(['message' => 'Nincs hozzárendelt borbély profil.'], 404);
        }

        $bookings = Booking::where('barber_id', $barber->id)
            ->orderBy('start_at', 'desc')
            ->get();

        return response()->json($bookings);
    }

    public function update(Request $request, Booking $booking): JsonResponse
    {
        $barber = $this->getBarberForUser($request);

        if (!$barber || $booking->barber_id !== $barber->id) {
            return response()->json(['message' => 'Hozzáférés megtagadva.'], 403);
        }

        $data = $request->validate([
            'customer_name'  => 'sometimes|required|string|max:255',
            'customer_email' => 'sometimes|required|email',
            'customer_phone' => 'sometimes|required|string|max:20',
            'start_at'       => 'sometimes|required|date',
            'duration_min'   => 'sometimes|integer|min:15|max:180',
            'note'           => 'nullable|string|max:1000',
            'status'         => 'sometimes|required|in:pending,confirmed,cancelled,completed',
        ]);

        $booking->update($data);

        return response()->json([
            'message' => 'Foglalás frissítve.',
            'booking' => $booking->fresh(),
        ]);
    }

    public function destroy(Request $request, Booking $booking): JsonResponse
    {
        $barber = $this->getBarberForUser($request);

        if (!$barber || $booking->barber_id !== $barber->id) {
            return response()->json(['message' => 'Hozzáférés megtagadva.'], 403);
        }

        $booking->update(['status' => 'cancelled']);

        return response()->json(['message' => 'Foglalás lemondva.']);
    }

    /**
     * Get breaks for the current barber.
     */
    public function breaks(Request $request): JsonResponse
    {
        $barber = $this->getBarberForUser($request);

        if (!$barber) {
            return response()->json(['message' => 'Nincs hozzárendelt borbély profil.'], 404);
        }

        $breaks = BarberBreak::where('barber_id', $barber->id)
            ->orderBy('start_at')
            ->get();

        return response()->json($breaks);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BookingCreateRequest;
use App\Mail\BookingConfirmedMail;
use App\Models\Booking;
use App\Models\Barber;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class BookingController extends Controller
{
    protected BookingService $bookingService;

    public function __construct(BookingService $bookingService)
    {
        $this->bookingService = $bookingService;
    }

    public function index(Request $request): JsonResponse
    {
        if ($request->user() && $request->user()->role === 'admin') {
           
            $bookings = Booking::with('barber')->orderBy('start_at')->get();
        } else {
          
            $bookings = Booking::where('customer_email', $request->user()->email ?? null)
                ->orWhere('user_id', $request->user()->id ?? null)
                ->with('barber')
                ->orderBy('start_at')
                ->get();
        }

        return response()->json($bookings);
    }

    public function show(Booking $booking): JsonResponse
    {
        return response()->json($booking->load('barber'));
    }

    public function store(BookingCreateRequest $request): JsonResponse
    {
        // Barbers cannot create bookings
        if ($request->user() && $request->user()->role === 'barber') {
            return response()->json([
                'message' => 'Borbélyként nem hozhatsz létre foglalást.',
            ], 403);
        }

        $startTime = Carbon::parse($request->start_at);
        $durationMin = $request->duration_min ?? 30;

        return DB::transaction(function () use ($request, $startTime, $durationMin) {
            $endTime = $startTime->clone()->addMinutes($durationMin);

            
            $conflict = Booking::where('barber_id', $request->barber_id)
                ->where('status', 'confirmed')
                ->where('start_at', '<', $endTime)
                ->lockForUpdate()
                ->get()
                ->first(function ($booking) use ($startTime) {
                    $existingEnd = \Carbon\Carbon::parse($booking->start_at)->addMinutes($booking->duration_min);
                    return $existingEnd > $startTime;
                });

            if ($conflict) {
                return response()->json([
                    'message' => 'Ez az időpont már foglalt.',
                    'errors' => ['start_at' => ['Ez az időpont már foglalt.']],
                ], 409);
            }

            $booking = Booking::create([
                'barber_id' => $request->barber_id,
                'user_id' => $request->user()?->id,
                'customer_name' => $request->customer_name,
                'customer_email' => $request->customer_email,
                'customer_phone' => $request->customer_phone,
                'start_at' => $startTime,
                'duration_min' => $durationMin,
                'note' => $request->note,
                'status' => 'confirmed',
            ]);

         
            try {
                Mail::to($booking->customer_email)->queue(new BookingConfirmedMail($booking->load('barber')));
            } catch (\Exception $e) {
                Log::error('E-mail küldési hiba: ' . $e->getMessage());
            }

            return response()->json([
                'message' => 'Foglalás sikeresen létrehozva.',
                'booking' => $booking->load('barber'),
            ], 201);
        });
    }

    public function update(BookingCreateRequest $request, Booking $booking): JsonResponse
    {
        $startTime = Carbon::parse($request->start_at);
        $durationMin = $request->duration_min ?? 30;

        
        if ($booking->start_at != $startTime) {
            if (!$this->bookingService->isSlotAvailable($request->barber_id, $startTime, $durationMin)) {
                return response()->json([
                    'message' => 'Ez az időpont már foglalt.',
                ], 409);
            }
        }

        $booking->update([
            'barber_id' => $request->barber_id,
            'customer_name' => $request->customer_name,
            'customer_email' => $request->customer_email,
            'customer_phone' => $request->customer_phone,
            'start_at' => $startTime,
            'duration_min' => $durationMin,
            'note' => $request->note,
        ]);

        return response()->json([
            'message' => 'Foglalás frissítve.',
            'booking' => $booking,
        ]);
    }

    public function destroy(Booking $booking): JsonResponse
    {
        $booking->update(['status' => 'cancelled']);

        return response()->json([
            'message' => 'Foglalás lemondva.',
        ]);
    }

    public function availability(Request $request): JsonResponse
    {
        $request->validate([
            'dateFrom' => 'required|date_format:Y-m-d',
            'dateTo' => 'required|date_format:Y-m-d|after_or_equal:dateFrom',
            'barberId' => 'required|exists:barbers,id',
            'duration' => 'nullable|integer|min:15',
        ]);

        $dateFrom = Carbon::parse($request->dateFrom);
        $dateTo = Carbon::parse($request->dateTo);
        $barberId = $request->barberId;
        $duration = $request->duration ?? 30;

        $slots = [];
        $current = $dateFrom->clone();

        while ($current <= $dateTo) {
            $daySlots = $this->bookingService->getAvailableSlots($barberId, $current, $duration);
            $slots = array_merge($slots, $daySlots);
            $current->addDay();
        }

        return response()->json([
            'range' => [
                'from' => $request->dateFrom,
                'to' => $request->dateTo,
            ],
            'barber_id' => $barberId,
            'slots' => $slots,
        ]);
    }

    /**
     * Get detailed day schedule for a barber (slots with status).
     */
    public function daySchedule(Request $request): JsonResponse
    {
        $request->validate([
            'barberId' => 'required|exists:barbers,id',
            'date' => 'required|date_format:Y-m-d',
            'duration' => 'nullable|integer|min:15',
        ]);

        $date = Carbon::parse($request->date);
        $barberId = $request->barberId;
        $duration = $request->duration ?? 30;

        $schedule = $this->bookingService->getDaySchedule($barberId, $date, $duration);

        return response()->json([
            'barber_id' => $barberId,
            'date' => $request->date,
            'duration' => $duration,
            'slots' => $schedule,
        ]);
    }

    /**
     * SOS Foglalás – find nearest available slots across ALL barbers.
     */
    public function sosSlots(Request $request): JsonResponse
    {
        $request->validate([
            'duration' => 'nullable|integer|min:15|max:180',
            'count' => 'nullable|integer|min:1|max:10',
        ]);

        $duration = $request->duration ?? 30;
        $count = $request->count ?? 4;

        $slots = $this->bookingService->getSosSlots($duration, $count);

        return response()->json([
            'duration' => $duration,
            'slots' => $slots,
        ]);
    }
}

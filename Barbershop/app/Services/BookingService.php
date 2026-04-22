<?php

namespace App\Services;

use App\Models\BarberBreak;
use App\Models\Booking;
use Carbon\Carbon;

class BookingService
{
    /**
     * Check if a slot is available (no booking conflict AND no break conflict).
     */
    public function isSlotAvailable(int $barberId, Carbon $startTime, int $durationMin = 30): bool
    {
        $endTime = $startTime->clone()->addMinutes($durationMin);

        // Check booking conflicts
        $conflictingBooking = Booking::where('barber_id', $barberId)
            ->where('status', 'confirmed')
            ->where('start_at', '<', $endTime)
            ->get()
            ->first(function ($booking) use ($startTime) {
                $existingEnd = Carbon::parse($booking->start_at)->addMinutes($booking->duration_min);
                return $existingEnd > $startTime;
            });

        if ($conflictingBooking !== null) {
            return false;
        }

        // Check break conflicts
        if ($this->isInBreak($barberId, $startTime, $endTime)) {
            return false;
        }

        return true;
    }

    /**
     * Check if a time range overlaps with any barber break.
     */
    public function isInBreak(int $barberId, Carbon $startTime, Carbon $endTime): bool
    {
        // Non-recurring breaks
        $directBreak = BarberBreak::where('barber_id', $barberId)
            ->where('recurring', false)
            ->where('start_at', '<', $endTime)
            ->where('end_at', '>', $startTime)
            ->exists();

        if ($directBreak) {
            return true;
        }

        // Recurring (daily) breaks — match by time of day only
        $recurringBreaks = BarberBreak::where('barber_id', $barberId)
            ->where('recurring', true)
            ->get();

        foreach ($recurringBreaks as $brk) {
            $breakStartToday = $startTime->clone()->setTimeFromTimeString($brk->start_at->format('H:i:s'));
            $breakEndToday = $startTime->clone()->setTimeFromTimeString($brk->end_at->format('H:i:s'));

            if ($startTime < $breakEndToday && $endTime > $breakStartToday) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get detailed day schedule for a barber on a specific date.
     * Returns slots with status: 'available', 'booked', 'break'.
     */
    public function getDaySchedule(int $barberId, Carbon $date, int $slotDuration = 30): array
    {
        $workStart = 9;
        $workEnd = 18;
        $slots = [];

        $current = $date->clone()->setTime($workStart, 0, 0);
        $endOfDay = $date->clone()->setTime($workEnd, 0, 0);

        // Pre-load bookings for the day
        $bookings = Booking::where('barber_id', $barberId)
            ->where('status', 'confirmed')
            ->whereDate('start_at', $date->toDateString())
            ->get();

        // Pre-load breaks for the day
        $breaks = BarberBreak::where('barber_id', $barberId)
            ->where(function ($q) use ($date) {
                $q->where(function ($q2) use ($date) {
                    $q2->where('recurring', false)
                        ->whereDate('start_at', '<=', $date->toDateString())
                        ->whereDate('end_at', '>=', $date->toDateString());
                })->orWhere('recurring', true);
            })
            ->get();

        while ($current < $endOfDay) {
            $slotEnd = $current->clone()->addMinutes($slotDuration);
            $status = 'available';

            // Check breaks
            foreach ($breaks as $brk) {
                if ($brk->recurring) {
                    $brkStart = $current->clone()->setTimeFromTimeString($brk->start_at->format('H:i:s'));
                    $brkEnd = $current->clone()->setTimeFromTimeString($brk->end_at->format('H:i:s'));
                } else {
                    $brkStart = Carbon::parse($brk->start_at);
                    $brkEnd = Carbon::parse($brk->end_at);
                }

                if ($current < $brkEnd && $slotEnd > $brkStart) {
                    $status = 'break';
                    break;
                }
            }

            // Check bookings (only if not already break)
            if ($status === 'available') {
                foreach ($bookings as $booking) {
                    $bookingStart = Carbon::parse($booking->start_at);
                    $bookingEnd = $bookingStart->clone()->addMinutes($booking->duration_min);

                    if ($current < $bookingEnd && $slotEnd > $bookingStart) {
                        $status = 'booked';
                        break;
                    }
                }
            }

            // Don't show past slots for today
            if ($date->isToday() && $current < now()) {
                $status = 'past';
            }

            $slots[] = [
                'time' => $current->format('H:i'),
                'datetime' => $current->toIso8601String(),
                'status' => $status,
            ];

            $current->addMinutes($slotDuration);
        }

        return $slots;
    }

    /**
     * Get available slots (backwards compatible).
     */
    public function getAvailableSlots(int $barberId, Carbon $date, int $slotDuration = 30): array
    {
        $schedule = $this->getDaySchedule($barberId, $date, $slotDuration);

        return array_values(array_map(
            fn($slot) => $slot['datetime'],
            array_filter($schedule, fn($slot) => $slot['status'] === 'available')
        ));
    }

    /**
     * Get next available slot.
     */
    public function getNextAvailableSlot(int $barberId, int $slotDuration = 30): ?Carbon
    {
        $workStart = 9;
        $workEnd = 18;

        $startTime = now();
        $minutes = (int) $startTime->format('i');
        $rounded = (int) (ceil($minutes / 15) * 15);
        if ($rounded === 60) {
            $startTime->addHour()->setMinute(0)->setSecond(0);
        } else {
            $startTime->setMinute($rounded)->setSecond(0);
        }

        if ($startTime->hour >= $workEnd) {
            $startTime = $startTime->clone()->addDay()->setTime($workStart, 0);
        } elseif ($startTime->hour < $workStart) {
            $startTime->setTime($workStart, 0);
        }

        for ($i = 0; $i < 100; $i++) {
            if ($this->isSlotAvailable($barberId, $startTime, $slotDuration)) {
                return $startTime;
            }

            $startTime = $startTime->addMinutes(15);

            if ($startTime->hour >= $workEnd) {
                $startTime = $startTime->clone()->addDay()->setTime($workStart, 0);
            }
        }

        return null;
    }

    /**
     * SOS Foglalás: find the N nearest available slots across ALL barbers
     * within the next $maxDays days.
     */
    public function getSosSlots(int $slotDuration = 30, int $count = 4, int $maxDays = 2): array
    {
        $workStart = 9;
        $workEnd = 18;

        $barbers = \App\Models\Barber::all();
        $candidates = [];

        foreach ($barbers as $barber) {
            $startTime = now();
            $minutes = (int) $startTime->format('i');
            $rounded = (int) (ceil($minutes / 15) * 15);
            if ($rounded === 60) {
                $startTime->addHour()->setMinute(0)->setSecond(0);
            } else {
                $startTime->setMinute($rounded)->setSecond(0);
            }

            if ($startTime->hour >= $workEnd) {
                $startTime = $startTime->clone()->addDay()->setTime($workStart, 0);
            } elseif ($startTime->hour < $workStart) {
                $startTime->setTime($workStart, 0);
            }

            $deadline = now()->addDays($maxDays)->setTime($workEnd, 0, 0);
            $found = 0;

            for ($i = 0; $i < 200 && $found < $count && $startTime <= $deadline; $i++) {
                if ($this->isSlotAvailable($barber->id, $startTime->clone(), $slotDuration)) {
                    $candidates[] = [
                        'barber_id' => $barber->id,
                        'barber_name' => $barber->name,
                        'barber_photo' => $barber->photo_url ? url($barber->photo_url) : null,
                        'barber_specialization' => $barber->specialization,
                        'datetime' => $startTime->clone()->toIso8601String(),
                        'date' => $startTime->clone()->format('Y-m-d'),
                        'time' => $startTime->clone()->format('H:i'),
                        'duration_min' => $slotDuration,
                    ];
                    $found++;
                }

                $startTime->addMinutes(15);

                if ($startTime->hour >= $workEnd) {
                    $startTime = $startTime->clone()->addDay()->setTime($workStart, 0);
                }
            }
        }

        // Sort all candidates by datetime (nearest first)
        usort($candidates, fn($a, $b) => strcmp($a['datetime'], $b['datetime']));

        // Return only the top N nearest slots
        return array_slice($candidates, 0, $count);
    }
}

<?php

namespace App\Services;

use App\Contracts\Calendar;
use App\Models\Booking;
use Illuminate\Support\Facades\Http;

/**
 * Keeps the university's campus calendar in step with Tempah bookings.
 */
class CampusCalendar implements Calendar
{
    public function push(Booking $booking): void
    {
        Http::baseUrl((string) config('services.calendar.url'))
            ->acceptJson()
            ->timeout(10)
            ->post('/events', [
                'reference' => $booking->uuid,
                'location' => $booking->facility->name,
                'starts_at' => $booking->starts_at->toIso8601String(),
                'ends_at' => $booking->ends_at->toIso8601String(),
                'title' => $booking->purpose,
            ])
            ->throw();
    }
}

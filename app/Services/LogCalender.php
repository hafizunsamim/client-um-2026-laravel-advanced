<?php

namespace App\Services;

use App\Contracts\Calendar;
use App\Models\Booking;
use Illuminate\Support\Facades\Log;

/**
 * For machines without the campus calendar: the event goes to the log.
 */
class LogCalendar implements Calendar
{
    public function push(Booking $booking): void
    {
        Log::info('Calendar event', ['reference' => $booking->uuid]);
    }
}

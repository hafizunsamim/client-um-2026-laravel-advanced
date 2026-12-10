<?php

namespace App\Jobs;

use App\Contracts\Calendar;
use App\Models\Booking;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class PushBookingToCalendar implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var array<int, int> seconds to wait before each retry */
    public array $backoff = [10, 60, 300, 900];

    public function __construct(public Booking $booking)
    {
        // A worker could pick the job up before the booking is committed, and not find it.
        $this->afterCommit();
    }

    public function handle(Calendar $calendar): void
    {
        $calendar->push($this->booking);
    }
}

<?php

namespace App\Listeners;

use App\Enums\BookingStatus;
use App\Events\BookingStatusChanged;
use App\Mail\BookingDecided;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

// Queued: the admin who presses Approve or Reject does not wait for the mail server.
class SendBookingDecision implements ShouldQueue
{
    public function handle(BookingStatusChanged $event): void
    {
        if ($event->status === BookingStatus::Cancelled) {
            return;
        }

        Mail::to($event->booking->user)->send(new BookingDecided($event->booking, $event->reason));
    }
}

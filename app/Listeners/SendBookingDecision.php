<?php

namespace App\Listeners;

use App\Enums\BookingStatus;
use App\Events\BookingStatusChanged;
use App\Mail\BookingDecided;
use Illuminate\Support\Facades\Mail;

class SendBookingDecision
{
    public function handle(BookingStatusChanged $event): void
    {
        if ($event->status === BookingStatus::Cancelled) {
            return;
        }

        Mail::to($event->booking->user)->send(new BookingDecided($event->booking, $event->reason));
    }
}

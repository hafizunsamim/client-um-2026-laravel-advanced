<?php

namespace App\Console\Commands;

use App\Mail\BookingReminder;
use App\Models\Booking;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

#[Signature('bookings:send-reminders')]
#[Description('Email everyone whose approved booking starts in the next 24 hours')]
class SendBookingReminders extends Command
{
    public function handle(): int
    {
        $bookings = Booking::with(['user', 'facility'])
            ->where('status', 'approved')
            ->whereNull('reminder_sent_at')
            ->whereBetween('starts_at', [now(), now()->addDay()])
            ->get();

        $sent = 0;
        foreach ($bookings as $booking) {
            // Claim the reminder first, so a second run (or a second server) skips it.
            $claimed = Booking::whereKey($booking->id)->whereNull('reminder_sent_at')->update(['reminder_sent_at' => now()]);

            if ($claimed === 1) {
                Mail::to($booking->user)->queue(new BookingReminder($booking));
                $sent++;
            }
        }

        $this->info("Queued {$sent} reminders.");

        return self::SUCCESS;
    }
}

<?php

namespace App\Actions;

use App\Enums\BookingStatus;
use App\Events\WaitlistSlotGiven;
use App\Mail\WaitlistSlotGiven as WaitlistSlotGivenMail;
use App\Models\Booking;
use App\Models\User;
use App\Models\WaitlistEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Cancels a booking and gives its slot to the first person waiting, in one transaction.
 */
class CancelBooking
{
    public function __construct(private ChangeBookingStatus $changeStatus) {}

    public function handle(Booking $booking, User $by): void
    {
        DB::transaction(function () use ($booking, $by) {
            // Lock the row: two cancellations of the same booking must not both promote someone.
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isActive()) {
                return;
            }

            $this->changeStatus->handle($locked, BookingStatus::Cancelled, $by);

            $entry = WaitlistEntry::where('facility_id', $locked->facility_id)
                ->where('starts_at', $locked->starts_at)
                ->where('ends_at', $locked->ends_at)
                ->orderBy('created_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if (! $entry) {
                return;
            }

            $promoted = Booking::create([
                'tenant_id' => $locked->tenant_id,
                'facility_id' => $locked->facility_id,
                'user_id' => $entry->user_id,
                'starts_at' => $locked->starts_at,
                'ends_at' => $locked->ends_at,
                'purpose' => 'From the waitlist',
                'attendees' => 1,
                'status' => 'approved',
            ]);

            $entry->delete();

            DB::afterCommit(function () use ($promoted) {
                Mail::to($promoted->user)->send(new WaitlistSlotGivenMail($promoted));
                WaitlistSlotGiven::dispatch($promoted);
            });
        });

        $booking->refresh();
    }
}

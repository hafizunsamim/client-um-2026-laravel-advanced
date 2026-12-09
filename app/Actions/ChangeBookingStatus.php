<?php

namespace App\Actions;

use App\Enums\BookingStatus;
use App\Events\BookingStatusChanged;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The one place a status changes: it checks the step, saves it, writes the history and announces it.
 */
class ChangeBookingStatus
{
    public function handle(Booking $booking, BookingStatus $next, User $by, ?string $reason = null): void
    {
        DB::transaction(function () use ($booking, $next, $by, $reason) {
            // Lock the row: two admins may decide at the same moment.
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $current = BookingStatus::from($booking->status);

            if (! $current->canBecome($next)) {
                throw ValidationException::withMessages([
                    'status' => "A {$current->value} booking cannot become {$next->value}.",
                ]);
            }

            $booking->status = $next->value;

            if ($next !== BookingStatus::Cancelled) {
                $booking->approved_by = $by->id;
            }

            $booking->save();

            $booking->transitions()->create([
                'tenant_id' => $booking->tenant_id,
                'user_id' => $by->id,
                'from' => $current->value,
                'to' => $next->value,
                'reason' => $reason,
            ]);

            BookingStatusChanged::dispatch($booking, $next, $reason);
        });
    }
}

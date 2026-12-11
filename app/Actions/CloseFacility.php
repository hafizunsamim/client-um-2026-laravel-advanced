<?php

namespace App\Actions;

use App\Enums\BookingStatus;
use App\Jobs\SendClosureNotice;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\FacilityClosure;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;

/**
 * Closes a facility for a while: no new bookings, and everyone already booked is cancelled and told.
 */
class CloseFacility
{
    public function __construct(private ChangeBookingStatus $changeStatus) {}

    public function handle(User $admin, Facility $facility, CarbonImmutable $startsAt, CarbonImmutable $endsAt, string $reason): FacilityClosure
    {
        [$closure, $cancelled] = DB::transaction(function () use ($admin, $facility, $startsAt, $endsAt, $reason) {
            // The same lock CreateBooking takes: no booking can slip in between the closure and the cancellations.
            Facility::whereKey($facility->id)->lockForUpdate()->first();

            $closure = FacilityClosure::create([
                'tenant_id' => $facility->tenant_id,
                'facility_id' => $facility->id,
                'closed_by' => $admin->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'reason' => $reason,
            ]);

            $bookings = Booking::overlapping($facility->id, $startsAt->toDateTimeString(), $endsAt->toDateTimeString())->get();

            // Through ChangeBookingStatus, so each cancellation is checked and kept in the history with the reason.
            foreach ($bookings as $booking) {
                $this->changeStatus->handle($booking, BookingStatus::Cancelled, $admin, "Facility closed: {$reason}");
            }

            return [$closure, $bookings];
        });

        if ($cancelled->isNotEmpty()) {
            // One job per email: a retry repeats only the one that failed, and one bad address does not stop the rest.
            Bus::batch($cancelled->map(fn (Booking $booking) => new SendClosureNotice($booking, $reason))->all())
                ->name("Closure of {$facility->name}")
                ->allowFailures()
                ->dispatch();
        }

        return $closure;
    }
}

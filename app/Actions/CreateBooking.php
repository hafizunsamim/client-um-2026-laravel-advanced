<?php

namespace App\Actions;

use App\Data\BookingData;
use App\Jobs\PushBookingToCalendar;
use App\Mail\BookingReceived;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\FacilityClosure;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * The one place a booking is made. The website, the API and the CSV import all call it,
 * so a rule added here applies to all three.
 */
class CreateBooking
{
    /**
     * A broken rule throws a ValidationException: Laravel turns it into a form error on the
     * website and a 422 in the API, and the import catches it to skip the row.
     */
    public function handle(User $user, Facility $facility, BookingData $data, string $status = 'pending'): Booking
    {
        if (! $facility->isOpenBetween($data->startsAt, $data->endsAt)) {
            throw ValidationException::withMessages(['starts_at' => 'The facility is closed at that time.']);
        }

        $closure = FacilityClosure::overlapping($facility->id, $data->startsAt->toDateTimeString(), $data->endsAt->toDateTimeString())->first();

        if ($closure) {
            throw ValidationException::withMessages(['starts_at' => "The facility is closed then: {$closure->reason}."]);
        }

        if ($data->attendees > $facility->capacity) {
            throw ValidationException::withMessages(['attendees' => "The facility only fits {$facility->capacity} people."]);
        }

        // Here, not in a controller, so the website, the API and the import all refuse a holiday.
        if ($holiday = $facility->holidayOn($data->startsAt)) {
            throw ValidationException::withMessages(['starts_at' => "{$data->startsAt->format('j M Y')} is a public holiday: {$holiday->name}."]);
        }

        $booking = DB::transaction(function () use ($user, $facility, $data, $status) {
            // Only one booking per facility at a time: the second request waits here, then sees the first one's row.
            Facility::whereKey($facility->id)->lockForUpdate()->first();

            if (Booking::overlapping($facility->id, $data->startsAt->toDateTimeString(), $data->endsAt->toDateTimeString())->exists()) {
                throw ValidationException::withMessages(['starts_at' => 'That time slot is already booked.']);
            }

            return Booking::create([
                'tenant_id' => $facility->tenant_id,
                'facility_id' => $facility->id,
                'user_id' => $user->id,
                'starts_at' => $data->startsAt,
                'ends_at' => $data->endsAt,
                'purpose' => $data->purpose,
                'attendees' => $data->attendees,
                'status' => $status,
            ]);
        });

        // The person does not wait for either. A calendar that is down is tried again; the booking stays.
        PushBookingToCalendar::dispatch($booking);
        Mail::to($user)->queue(new BookingReceived($booking));

        return $booking;
    }
}

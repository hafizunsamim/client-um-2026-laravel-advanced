<?php

namespace App\Actions;

use App\Contracts\Calendar;
use App\Data\BookingData;
use App\Mail\BookingReceived;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * The one place a booking is made. The website, the API and the CSV import all call it,
 * so a rule added here applies to all three.
 */
class CreateBooking
{
    public function __construct(private Calendar $calendar) {}

    /**
     * A broken rule throws a ValidationException: Laravel turns it into a form error on the
     * website and a 422 in the API, and the import catches it to skip the row.
     */
    public function handle(User $user, Facility $facility, BookingData $data, string $status = 'pending'): Booking
    {
        if (! $facility->isOpenBetween($data->startsAt, $data->endsAt)) {
            throw ValidationException::withMessages(['starts_at' => 'The facility is closed at that time.']);
        }

        if ($data->attendees > $facility->capacity) {
            throw ValidationException::withMessages(['attendees' => "The facility only fits {$facility->capacity} people."]);
        }

        try {
            // Both or neither: if the calendar fails, the booking is rolled back too.
            $booking = DB::transaction(function () use ($user, $facility, $data, $status) {
                // Only one booking per facility at a time: the second request waits here, then sees the first one's row.
                Facility::whereKey($facility->id)->lockForUpdate()->first();

                if (Booking::overlapping($facility->id, $data->startsAt->toDateTimeString(), $data->endsAt->toDateTimeString())->exists()) {
                    throw ValidationException::withMessages(['starts_at' => 'That time slot is already booked.']);
                }

                $booking = Booking::create([
                    'tenant_id' => $facility->tenant_id,
                    'facility_id' => $facility->id,
                    'user_id' => $user->id,
                    'starts_at' => $data->startsAt,
                    'ends_at' => $data->endsAt,
                    'purpose' => $data->purpose,
                    'attendees' => $data->attendees,
                    'status' => $status,
                ]);

                $this->calendar->push($booking);

                return $booking;
            });
        } catch (ConnectionException|RequestException $e) {
            report($e);

            throw ValidationException::withMessages([
                'starts_at' => 'The campus calendar is not answering. Nothing was booked, please try again.',
            ]);
        }

        // After the commit: an email cannot be rolled back.
        Mail::to($user)->send(new BookingReceived($booking));

        return $booking;
    }
}

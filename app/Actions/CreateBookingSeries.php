<?php

namespace App\Actions;

use App\Data\BookingData;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\PublicHoliday;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The same slot once a week until a date. Public holidays are skipped; any other problem books nothing.
 */
class CreateBookingSeries
{
    public function __construct(private CreateBooking $createBooking) {}

    /**
     * @return array{bookings: list<Booking>, skipped: array<string, string>} skipped: date => holiday name
     */
    public function handle(User $user, Facility $facility, BookingData $firstWeek, CarbonImmutable $until): array
    {
        // One query for the whole series, not one per week.
        $holidays = PublicHoliday::whereBetween('date', [$firstWeek->startsAt->toDateString(), $until->toDateString()])
            ->pluck('name', 'date');

        // One transaction: a clash in week 4 rolls back weeks 1 to 3. Mail and calendar jobs wait for the commit.
        return DB::transaction(function () use ($user, $facility, $firstWeek, $until, $holidays) {
            $bookings = [];
            $skipped = [];

            for ($week = 0; $firstWeek->startsAt->addWeeks($week)->lte($until->endOfDay()); $week++) {
                $startsAt = $firstWeek->startsAt->addWeeks($week);

                // A holiday is not a clash: nobody teaches that day, so skip the week and say why.
                if ($holiday = $holidays->get($startsAt->toDateString())) {
                    $skipped[$startsAt->format('j M Y')] = $holiday;

                    continue;
                }

                try {
                    // Each week goes through CreateBooking, so it meets every rule a single booking meets.
                    $bookings[] = $this->createBooking->handle($user, $facility, new BookingData(
                        $startsAt, $firstWeek->endsAt->addWeeks($week), $firstWeek->purpose, $firstWeek->attendees,
                    ));
                } catch (ValidationException $e) {
                    // The person needs to know which week failed, not only that one did.
                    throw ValidationException::withMessages([
                        'from' => $startsAt->format('j M Y').': '.collect($e->errors())->flatten()->first(),
                    ]);
                }
            }

            return ['bookings' => $bookings, 'skipped' => $skipped];
        });
    }
}

<?php

namespace App\Http\Controllers;

use App\Actions\CreateBookingSeries;
use App\Http\Requests\StoreBookingSeriesRequest;
use Illuminate\Http\RedirectResponse;

class BookingSeriesController extends Controller
{
    public function store(StoreBookingSeriesRequest $request, CreateBookingSeries $createSeries): RedirectResponse
    {
        ['bookings' => $bookings, 'skipped' => $skipped] = $createSeries->handle(
            $request->user(), $request->facility(), $request->firstWeek(), $request->until(),
        );

        $status = count($bookings).' weekly bookings received. An admin will confirm them shortly.';

        // Say which weeks were left out and why, so nobody thinks a week was lost.
        if ($skipped) {
            $status .= ' Skipped, public holiday: '.collect($skipped)->map(fn (string $name, string $date) => "{$date} ({$name})")->join(', ').'.';
        }

        return redirect()->route('bookings.index')->with('status', $status);
    }
}

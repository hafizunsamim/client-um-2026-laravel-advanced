<?php

namespace App\Http\Controllers;

use App\Actions\ChangeBookingStatus;
use App\Actions\CreateBooking;
use App\Data\BookingData;
use App\Enums\BookingStatus;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $bookings = $request->user()->bookings()
            ->with('facility.building')
            ->orderByDesc('starts_at')
            ->paginate(15);

        return view('bookings.index', compact('bookings'));
    }

    public function store(StoreBookingRequest $request, CreateBooking $createBooking): RedirectResponse
    {
        $booking = $createBooking->handle($request->user(), $request->facility(), BookingData::from($request->validated()));

        return redirect()->route('bookings.show', $booking)
            ->with('status', 'Booking received. An admin will confirm it shortly.');
    }

    public function show(Booking $booking): View
    {
        $booking->load(['facility.building', 'user', 'approver', 'transitions.user']);

        return view('bookings.show', compact('booking'));
    }

    public function cancel(Request $request, Booking $booking, ChangeBookingStatus $changeStatus): RedirectResponse
    {
        abort_unless($booking->user_id === $request->user()->id || $request->user()->isAdmin(), 403);

        if ($booking->isActive()) {
            $changeStatus->handle($booking, BookingStatus::Cancelled, $request->user());
        }

        return redirect()->route('bookings.index')->with('status', 'Booking cancelled.');
    }
}

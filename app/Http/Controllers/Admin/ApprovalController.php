<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ChangeBookingStatus;
use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function index(Request $request): View
    {
        $bookings = Booking::where('tenant_id', $request->user()->tenant_id)
            ->where('status', 'pending')
            ->with(['facility.building', 'user'])
            ->orderBy('starts_at')
            ->paginate(20);

        return view('admin.approvals', compact('bookings'));
    }

    public function approve(Request $request, Booking $booking, ChangeBookingStatus $changeStatus): RedirectResponse
    {
        Gate::authorize('decide', $booking);

        $changeStatus->handle($booking, BookingStatus::Approved, $request->user());

        return back()->with('status', 'Booking approved.');
    }

    public function reject(Request $request, Booking $booking, ChangeBookingStatus $changeStatus): RedirectResponse
    {
        Gate::authorize('decide', $booking);

        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        $changeStatus->handle($booking, BookingStatus::Rejected, $request->user(), $data['reason']);

        return back()->with('status', 'Booking rejected.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Building;
use App\Models\Facility;
use App\Support\CurrentFaculty;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FacilityController extends Controller
{
    public function index(Request $request, CurrentFaculty $faculty): View
    {
        $week = CarbonImmutable::parse($request->query('week', 'today'))->startOfWeek();
        $days = collect(range(0, 4))->map(fn (int $offset) => $week->addDays($offset));

        $buildings = Building::where('tenant_id', $faculty->id())->orderBy('name')->get();
        $building = $buildings->firstWhere('uuid', $request->query('building')) ?? $buildings->first();

        $facilities = Facility::where('tenant_id', $faculty->id())
            ->where('building_id', $building?->id)
            ->orderBy('name')
            ->get();

        // One query for the whole week, grouped by facility and day, so the view only looks things up.
        // A plain date range can use the index on (facility_id, starts_at); whereDate() cannot.
        $bookings = Booking::with(['user:id,name', 'approver:id,name'])
            ->whereIn('facility_id', $facilities->modelKeys())
            ->active()
            ->where('starts_at', '>=', $week)
            ->where('starts_at', '<', $week->addDays(5))
            ->orderBy('starts_at')
            ->get()
            ->groupBy(fn (Booking $booking) => $booking->facility_id.'|'.$booking->starts_at->toDateString());

        return view('facilities.index', compact('week', 'days', 'buildings', 'building', 'facilities', 'bookings'));
    }

    public function show(Request $request, Facility $facility): View
    {
        $week = CarbonImmutable::parse($request->query('week', 'today'))->startOfWeek();

        $bookings = $facility->bookings()
            ->with('user')
            ->active()
            ->whereBetween('starts_at', [$week, $week->addWeek()])
            ->orderBy('starts_at')
            ->get();

        return view('facilities.show', compact('facility', 'week', 'bookings'));
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\WaitlistEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WaitlistController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'facility' => ['required', 'string'],
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ]);

        $facility = Facility::where('tenant_id', $request->user()->tenant_id)
            ->where('uuid', $data['facility'])
            ->firstOrFail();

        $taken = Booking::overlapping($facility->id, $data['starts_at'], $data['ends_at'])->exists();

        if (! $taken) {
            return back()->withErrors(['starts_at' => 'That slot is free. Book it instead.']);
        }

        WaitlistEntry::firstOrCreate([
            'tenant_id' => $facility->tenant_id,
            'facility_id' => $facility->id,
            'user_id' => $request->user()->id,
            'starts_at' => $data['starts_at'],
            'ends_at' => $data['ends_at'],
        ]);

        return back()->with('status', "You're on the waitlist. We'll tell you if the slot frees up.");
    }
}

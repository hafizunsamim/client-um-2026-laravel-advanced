<?php

namespace App\Http\Controllers\Admin;

use App\Actions\CloseFacility;
use App\Http\Controllers\Controller;
use App\Models\Facility;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ClosureController extends Controller
{
    // The route binding already hides another faculty's facility (404), and can:admin keeps out non-admins.
    public function store(Request $request, Facility $facility, CloseFacility $closeFacility): RedirectResponse
    {
        $data = $request->validate([
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $closeFacility->handle(
            $request->user(), $facility,
            CarbonImmutable::parse($data['starts_at']), CarbonImmutable::parse($data['ends_at']), $data['reason'],
        );

        return back()->with('status', "{$facility->name} is closed. Everyone booked in that time has been told.");
    }
}

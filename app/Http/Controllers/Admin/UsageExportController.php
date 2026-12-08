<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UsageExportController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        $bookings = Booking::where('tenant_id', $request->user()->tenant_id)
            // withCount() lets the database count; loading every booking only to count it fills the memory.
            ->with([
                'facility' => fn ($query) => $query->withCount('bookings'),
                'facility.building',
                'user' => fn ($query) => $query->withCount('bookings'),
                'approver',
            ])
            ->orderBy('starts_at')
            // Many bookings start at the same time. A unique last column keeps the order fixed between
            // chunks, so no row is skipped or repeated.
            ->orderBy('id');

        // Written row by row to the browser; the whole file is never held in memory.
        return response()->streamDownload(function () use ($bookings) {
            $out = fopen('php://output', 'w');

            fputcsv($out, [
                'Reference', 'Building', 'Facility', 'Type', 'Date', 'Start', 'End', 'Hours', 'Facility bookings (all)',
                'Booked by', 'Role', 'Their bookings (all)', 'Purpose', 'Attendees', 'Status', 'Approved by',
            ], escape: '\\');

            foreach ($bookings->lazy(500) as $booking) {
                fputcsv($out, [
                    $booking->uuid,
                    $booking->facility->building->name,
                    $booking->facility->name,
                    $booking->facility->type,
                    $booking->starts_at->format('Y-m-d'),
                    $booking->starts_at->format('H:i'),
                    $booking->ends_at->format('H:i'),
                    round($booking->starts_at->diffInMinutes($booking->ends_at) / 60, 2),
                    $booking->facility->bookings_count,
                    $booking->user->name,
                    $booking->user->role,
                    $booking->user->bookings_count,
                    $booking->purpose,
                    $booking->attendees,
                    $booking->status,
                    $booking->approver?->name,
                ], escape: '\\');
            }

            fclose($out);
        }, 'usage-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }
}

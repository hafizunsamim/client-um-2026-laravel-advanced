@extends('layouts.app', ['title' => 'Approvals'])

@section('content')
<h1>Waiting for approval</h1>

@if ($bookings->isEmpty())
    <p class="panel">Nothing to approve. New requests appear here.</p>
@else
    <table>
        <thead><tr><th>When</th><th>Facility</th><th>Requested by</th><th>Purpose</th><th class="num">People</th><th></th></tr></thead>
        <tbody>
        @foreach ($bookings as $booking)
            <tr>
                <td>{{ $booking->starts_at->format('D j M, H:i') }}–{{ $booking->ends_at->format('H:i') }}</td>
                <td>{{ $booking->facility->name }} <span class="muted">· {{ $booking->facility->building->name }}</span></td>
                <td>{{ $booking->user->name }}</td>
                <td>{{ $booking->purpose }}</td>
                <td class="num">{{ $booking->attendees }}</td>
                <td class="toolbar">
                    <form method="POST" action="{{ route('admin.approvals.approve', $booking) }}">@csrf<button class="btn" type="submit">Approve</button></form>
                    <form method="POST" action="{{ route('admin.approvals.reject', $booking) }}">@csrf<input name="reason" aria-label="Reason to reject" placeholder="Reason" maxlength="255" required><button class="btn danger" type="submit">Reject</button></form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    {{ $bookings->links('partials.pagination') }}
@endif
@endsection

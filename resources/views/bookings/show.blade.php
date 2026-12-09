@extends('layouts.app', ['title' => 'Booking'])

@section('content')
<h1>{{ $booking->facility->name }}, {{ $booking->starts_at->format('D j M Y') }}</h1>

<div class="panel">
    <table>
        <tr><th>Time</th><td>{{ $booking->starts_at->format('H:i') }}–{{ $booking->ends_at->format('H:i') }}</td></tr>
        <tr><th>Building</th><td>{{ $booking->facility->building->name }}</td></tr>
        <tr><th>Booked by</th><td>{{ $booking->user->name }}</td></tr>
        <tr><th>Purpose</th><td>{{ $booking->purpose }}</td></tr>
        <tr><th>Attendees</th><td>{{ $booking->attendees }}</td></tr>
        <tr><th>Status</th><td><span class="badge {{ $booking->status }}">{{ ucfirst($booking->status) }}</span>
            @if ($booking->approver) <span class="muted">by {{ $booking->approver->name }}</span> @endif</td></tr>
        <tr><th>Reference</th><td><code>{{ $booking->uuid }}</code></td></tr>
    </table>
</div>

@if ($booking->transitions->isNotEmpty())
    <h2>History</h2>
    <table>
        <thead><tr><th>When</th><th>Who</th><th>Change</th><th>Reason</th></tr></thead>
        <tbody>
        @foreach ($booking->transitions as $change)
            <tr>
                <td>{{ $change->created_at->format('D j M, H:i') }}</td>
                <td>{{ $change->user->name }}</td>
                <td>{{ ucfirst($change->from) }} → {{ ucfirst($change->to) }}</td>
                <td>{{ $change->reason ?? '–' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif

@if ($booking->isActive() && $booking->user_id === auth()->id())
    <form method="POST" action="{{ route('bookings.cancel', $booking) }}">
        @csrf
        <button class="btn danger" type="submit">Cancel booking</button>
    </form>
@endif
@endsection

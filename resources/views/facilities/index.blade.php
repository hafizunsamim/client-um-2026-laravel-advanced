@extends('layouts.app', ['title' => 'Facilities'])

@section('content')
<h1>Availability, week of {{ $week->format('j M Y') }}</h1>

<form class="toolbar" method="GET" action="{{ route('facilities.index') }}">
    <label for="building" class="muted">Building</label>
    <select id="building" name="building" onchange="this.form.submit()">
        @foreach ($buildings as $option)
            <option value="{{ $option->uuid }}" @selected($building?->is($option))>{{ $option->name }}</option>
        @endforeach
    </select>
    <input type="hidden" name="week" value="{{ $week->toDateString() }}">
    <noscript><button class="btn secondary" type="submit">Show</button></noscript>
    <span class="spacer"></span>
    <a class="btn secondary" href="{{ route('facilities.index', ['building' => $building?->uuid, 'week' => $week->subWeek()->toDateString()]) }}">Previous week</a>
    <a class="btn secondary" href="{{ route('facilities.index', ['building' => $building?->uuid]) }}">This week</a>
    <a class="btn secondary" href="{{ route('facilities.index', ['building' => $building?->uuid, 'week' => $week->addWeek()->toDateString()]) }}">Next week</a>
</form>

@if ($facilities->isEmpty())
    <p class="panel">No facilities in this building yet.</p>
@else
<div class="calendar" @auth data-live-channel="tenant.{{ auth()->user()->tenant->uuid }}" @endauth>
    <table>
        <thead>
            <tr>
                <th class="facility">Facility</th>
                @foreach ($days as $day)
                    <th @class(['today' => $day->isToday()])>{{ $day->format('D j M') }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
        @foreach ($facilities as $facility)
            <tr>
                <th class="facility" scope="row">
                    <a href="{{ route('facilities.show', $facility) }}">{{ $facility->name }}</a>
                    <small>{{ $building->name }} · {{ ucfirst($facility->type) }} · {{ $facility->capacity }} seats · {{ $facility->hours() }}</small>
                </th>
                @foreach ($days as $day)
                    @php
                        $dayBookings = $bookings->get($facility->id.'|'.$day->toDateString(), collect());
                        $bookedHours = $dayBookings->sum(fn ($b) => $b->starts_at->diffInMinutes($b->ends_at) / 60);
                    @endphp
                    <td @class(['today' => $day->isToday()])>
                        @forelse ($dayBookings as $booking)
                            <div class="slot {{ $booking->status }}" title="{{ $booking->purpose }}@if($booking->approver) · approved by {{ $booking->approver->name }}@endif">
                                <span class="time">{{ $booking->starts_at->format('H:i') }}–{{ $booking->ends_at->format('H:i') }}</span>
                                {{ $booking->user->name }}
                            </div>
                        @empty
                            <span class="free">Free all day</span>
                        @endforelse
                        @if ($bookedHours > 0)
                            <small class="muted">{{ $bookedHours }} h booked</small>
                        @endif
                    </td>
                @endforeach
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<p class="muted">Navy: approved. Gold: waiting for approval. Facilities are closed on weekends.</p>
@endif
@endsection

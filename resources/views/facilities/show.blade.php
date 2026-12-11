@extends('layouts.app', ['title' => $facility->name])

@section('content')
<h1>{{ $facility->name }}</h1>
<p class="muted">{{ $facility->building->name }} · {{ ucfirst($facility->type) }} · {{ $facility->capacity }} seats · open {{ $facility->hours() }}, Monday to Friday</p>

<div class="split">
    <section>
        <h2>Book this facility</h2>
        <form class="form" method="POST" action="{{ route('bookings.store') }}">
            @csrf
            <input type="hidden" name="facility" value="{{ $facility->uuid }}">
            <div class="row">
                <label>Starts
                    <input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" required>
                </label>
                <label>Ends
                    <input type="datetime-local" name="ends_at" value="{{ old('ends_at') }}" required>
                </label>
            </div>
            <label>Purpose
                <input type="text" name="purpose" value="{{ old('purpose') }}" maxlength="255" required>
            </label>
            <label>Attendees <span class="hint">Up to {{ $facility->capacity }}</span>
                <input type="number" name="attendees" value="{{ old('attendees', 1) }}" min="1" max="{{ $facility->capacity }}" required>
            </label>
            <label>Repeat every week for <span class="hint">1 to 14 weeks</span>
                <input type="number" name="repeat_weeks" value="{{ old('repeat_weeks', 1) }}" min="1" max="14">
            </label>
            <div><button class="btn" type="submit">Request booking</button></div>
        </form>

        @can('admin')
            <h2>Close for repairs</h2>
            <form class="form" method="POST" action="{{ route('admin.closures.store', $facility) }}">
                @csrf
                <div class="row">
                    <label>From
                        <input type="datetime-local" name="starts_at" required>
                    </label>
                    <label>Until
                        <input type="datetime-local" name="ends_at" required>
                    </label>
                </div>
                <label>Reason
                    <input type="text" name="reason" maxlength="255" required>
                </label>
                <div><button class="btn danger" type="submit">Close and tell everyone booked</button></div>
            </form>
        @endcan
    </section>

    <section>
        <h2>Booked, week of {{ $week->format('j M') }}</h2>
        @if ($bookings->isEmpty())
            <p class="muted">Nothing booked this week.</p>
        @else
            <table>
                <thead><tr><th>When</th><th>Who</th><th>Status</th></tr></thead>
                <tbody>
                @foreach ($bookings as $booking)
                    <tr>
                        <td>{{ $booking->starts_at->format('D j M, H:i') }}–{{ $booking->ends_at->format('H:i') }}</td>
                        <td>{{ $booking->user->name }}</td>
                        <td><span class="badge {{ $booking->status }}">{{ ucfirst($booking->status) }}</span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </section>
</div>

<section>
    <h2>Book every week</h2>
    <form class="form" method="POST" action="{{ route('booking-series.store') }}">
        @csrf
        <input type="hidden" name="facility" value="{{ $facility->uuid }}">
        <div class="row">
            <label>Every
                <select name="weekday">
                    @foreach ([1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday'] as $number => $day)
                        <option value="{{ $number }}" @selected(old('weekday') == $number)>{{ $day }}</option>
                    @endforeach
                </select>
            </label>
            <label>From <input type="time" name="starts" value="{{ old('starts') }}" required></label>
            <label>To <input type="time" name="ends" value="{{ old('ends') }}" required></label>
        </div>
        <div class="row">
            <label>First week <input type="date" name="from" value="{{ old('from') }}" required></label>
            <label>Last week <span class="hint">14 weeks at most</span>
                <input type="date" name="until" value="{{ old('until') }}" required>
            </label>
        </div>
        <label>Purpose
            <input type="text" name="purpose" value="{{ old('purpose') }}" maxlength="255" required>
        </label>
        <label>Attendees <span class="hint">Up to {{ $facility->capacity }}</span>
            <input type="number" name="attendees" value="{{ old('attendees', 1) }}" min="1" max="{{ $facility->capacity }}" required>
        </label>
        <div><button class="btn" type="submit">Request every week</button> <span class="hint">Public holidays are skipped.</span></div>
    </form>
</section>
@endsection

@extends('layouts.app', ['title' => 'Dashboard'])

@section('content')
<div class="toolbar">
    <h1>Usage, week of {{ $weekStart->format('j M Y') }}</h1>
    <span class="spacer"></span>
    <a class="btn secondary" href="{{ route('admin.reports.usage') }}">Download usage CSV</a>
</div>

<div class="stats">
    <div class="stat"><div class="value">{{ number_format($stats['bookings_this_week']) }}</div><div class="label">Bookings this week</div></div>
    <div class="stat"><div class="value">{{ number_format($stats['hours_this_week'], 1) }}</div><div class="label">Hours booked this week</div></div>
    <div class="stat"><div class="value">{{ number_format($stats['pending']) }}</div><div class="label">Waiting for approval</div></div>
    <div class="stat"><div class="value">{{ $stats['approval_rate'] }}%</div><div class="label">Approved, last 30 days</div></div>
</div>

<div class="split">
    <section>
        <h2>Busiest facilities this week</h2>
        @if (empty($stats['busiest']))
            <p class="muted">No bookings this week.</p>
        @else
            <table>
                <thead><tr><th>Facility</th><th class="num">Bookings</th></tr></thead>
                <tbody>
                @foreach ($stats['busiest'] as $row)
                    <tr><td>{{ $row['name'] }}</td><td class="num">{{ $row['total'] }}</td></tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </section>
    <section>
        <h2>By building</h2>
        @if (empty($stats['by_building']))
            <p class="muted">No bookings this week.</p>
        @else
            <table>
                <thead><tr><th>Building</th><th class="num">Bookings</th></tr></thead>
                <tbody>
                @foreach ($stats['by_building'] as $row)
                    <tr><td>{{ $row['name'] }}</td><td class="num">{{ $row['total'] }}</td></tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </section>
</div>
@endsection

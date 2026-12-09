<p>Hi {{ $booking->user->name }},</p>
<p>Your booking for <strong>{{ $booking->facility->name }}</strong> on
    {{ $booking->starts_at->format('l j F Y, H:i') }} was <strong>{{ $booking->status }}</strong>.</p>
@if ($reason)
    <p>Reason: {{ $reason }}</p>
@endif
<p>Tempah</p>

<p>Hi {{ $booking->user->name }},</p>
<p><strong>{{ $booking->facility->name }}</strong> is closed on
{{ $booking->starts_at->format('l j F Y') }}, so your booking for {{ $booking->starts_at->format('H:i') }}–{{ $booking->ends_at->format('H:i') }} was cancelled.</p>
<p>Reason: {{ $reason }}</p>
<p>Please book another facility. Reference: {{ $booking->uuid }}</p>
<p>Tempah</p>

<p>Usage reports for {{ $date }}: <strong>{{ $sent }} sent</strong>, <strong>{{ $failed }} failed</strong>.</p>
@if ($failed)
    <p>See the failed jobs in Horizon, or run <code>php artisan queue:failed</code>.</p>
@endif
<p>Tempah</p>

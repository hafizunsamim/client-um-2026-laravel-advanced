<?php

namespace App\Jobs;

use App\Mail\UsageReport;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\Tenant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendUsageReport implements ShouldQueue
{
    use Batchable, Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [60, 300];

    public int $timeout = 30;

    public function __construct(public Tenant $tenant, public User $admin, public string $date) {}

    public function handle(): void
    {
        // A queued job has no request and no logged-in user, so it sets the faculty itself.
        $this->tenant->execute(fn () => $this->send());
    }

    private function send(): void
    {
        $date = CarbonImmutable::parse($this->date);

        $bookings = Booking::whereDate('starts_at', $date)->active()->count();
        $cancelled = Booking::whereDate('starts_at', $date)->where('status', 'cancelled')->count();

        $busiest = Facility::where('tenant_id', $this->tenant->id)
            ->withCount(['bookings' => fn ($query) => $query->whereDate('starts_at', $date)->active()])
            ->orderByDesc('bookings_count')
            ->limit(5)
            ->get()
            ->pluck('bookings_count', 'name')
            ->all();

        Mail::to($this->admin)->send(new UsageReport($this->tenant, $date, $bookings, $cancelled, $busiest));
    }
}

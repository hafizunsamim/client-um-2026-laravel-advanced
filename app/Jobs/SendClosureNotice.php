<?php

namespace App\Jobs;

use App\Mail\BookingClosed;
use App\Models\Booking;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendClosureNotice implements ShouldQueue
{
    use Batchable, Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [60, 300];

    public function __construct(public Booking $booking, public string $reason) {}

    public function handle(): void
    {
        Mail::to($this->booking->user)->send(new BookingClosed($this->booking, $this->reason));
    }
}
